<?php

namespace App\Http\Controllers;

use App\Http\Requests\CompanyRequest;
use App\Models\Company;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;
use libphonenumber\PhoneNumberUtil;
use Locale;
use Spatie\Permission\Models\Role;

class CompanyController extends Controller
{
    public function index(): View
    {
        $companies = Company::with('users')
            ->withCount(['users', 'contracts'])
            ->latest()
            ->paginate(9);

        return view('companies.index', compact('companies'));
    }

    public function create(Request $request): View
    {
        $employees = User::whereHas('roles', fn ($query) => $query->where('name', 'employee'))
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'phone']);
        $customers = User::whereHas('roles', fn ($query) => $query->where('name', 'customer'))
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'phone']);
        $countries = $this->countries();
        [$representatives, $nextRepresentativeIndex] = $this->resolveRepresentativeState($request, $customers);

        return view('companies.create', [
            'employees' => $employees,
            'customers' => $customers,
            'countries' => $countries,
            'selectedEmployeeIds' => $this->selectedIds($request, 'employee_ids'),
            'selectedCustomerIds' => $this->selectedIds($request, 'customer_ids'),
            'representatives' => $representatives,
            'nextRepresentativeIndex' => $nextRepresentativeIndex,
            'initialStep' => $this->resolveInitialStep($request),
        ]);
    }

    public function show($id): View
    {
        $company = Company::with(['users.roles', 'contracts.user'])
            ->withCount(['contracts'])
            ->findOrFail($id);

        $salesEmployees = $company->users
            ->filter(fn (User $user): bool => $user->pivot?->type === 'employee'
                || ($user->pivot?->type === null && $user->hasRole('employee')))
            ->values();

        $companyRepresentatives = $company->users
            ->filter(fn (User $user): bool => $user->pivot?->type === 'customer'
                || ($user->pivot?->type === null && ! $user->hasRole('employee')))
            ->values();

        return view('companies.show', compact('company', 'salesEmployees', 'companyRepresentatives'));
    }

    public function store(CompanyRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $companyPhone = $request->formatPhoneNumber($validated['phone'], $validated['phone_country']);

        DB::transaction(function () use ($validated, $companyPhone, $request): void {
            $company = Company::create([
                'name' => $validated['name'],
                'user_id' => auth()->id(),
                'location' => $validated['location'],
                'phone' => $companyPhone,
            ]);

            $pivotUsers = [];

            foreach ($validated['employee_ids'] as $employeeId) {
                $pivotUsers[(int) $employeeId] = ['type' => 'employee'];
            }

            foreach ($validated['customer_ids'] ?? [] as $customerId) {
                $pivotUsers[(int) $customerId] = ['type' => 'customer'];
            }

            if (! empty($validated['representatives'])) {
                $customerRole = Role::findOrCreate('customer');

                foreach ($validated['representatives'] as $representative) {
                    $representativePhone = $request->formatPhoneNumber(
                        $representative['phone'],
                        $representative['country'],
                    );

                    $customer = User::create([
                        'name' => $representative['name'],
                        'email' => $representative['email'],
                        'phone' => $representativePhone,
                        'password' => Hash::make($representativePhone),
                    ]);

                    $customer->assignRole($customerRole);
                    $pivotUsers[$customer->id] = ['type' => 'customer'];
                }
            }

            $company->users()->sync($pivotUsers);
        });

        return redirect()->route('company.index')
            ->with('success', 'Company created successfully.');
    }

    public function edit(Request $request, int $id): View
    {
        $company = Company::with('users')->findOrFail($id);
        $users = User::orderBy('name')->get();
        $selectedUserIds = $this->selectedIds(
            $request,
            'user_ids',
            $company->users->pluck('id')->all()
        );

        return view('companies.edit', compact('company', 'users', 'selectedUserIds'));
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $company = Company::findOrFail($id);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'location' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:20'],
            'user_ids' => ['nullable', 'array'],
            'user_ids.*' => ['integer', 'distinct', 'exists:users,id'],
        ]);

        $company->update([
            'name' => $validated['name'],
            'location' => $validated['location'],
            'phone' => $validated['phone'],
        ]);
        $company->users()->sync($validated['user_ids'] ?? []);

        return redirect()->route('company.index')
            ->with('success', 'Company updated successfully.');
    }

    public function destroy(int $id): RedirectResponse
    {
        $company = Company::findOrFail($id);

        if ($company->contracts()->exists()) {
            return redirect()->route('company.index')
                ->with('error', 'This company cannot be deleted because it has contracts.');
        }

        $company->delete();

        return redirect()->route('company.index')
            ->with('success', 'Company deleted successfully.');
    }

    /**
     * @return array<int, array{region: string, name: string, calling_code: int}>
     */
    private function countries(): array
    {
        $countries = [];

        foreach ($this->phoneNumberUtil()->getSupportedRegions() as $region) {
            $countries[] = [
                'region' => $region,
                'name' => Locale::getDisplayRegion('-'.$region, 'en') ?: $region,
                'calling_code' => $this->phoneNumberUtil()->getCountryCodeForRegion($region),
            ];
        }

        usort($countries, fn (array $first, array $second): int => $first['name'] <=> $second['name']);

        return $countries;
    }

    /**
     * @param  array<int, int|string>  $default
     * @return array<int, int>
     */
    private function selectedIds(Request $request, string $key, array $default = []): array
    {
        $values = $request->old($key, $default);

        return is_array($values) ? array_map('intval', $values) : [];
    }

    /**
     * Prepare initial representative form cards and the next JS field index.
     *
     * @return array{0: array<int|string, array<string, mixed>>, 1: int}
     */
    private function resolveRepresentativeState(Request $request, Collection $customers): array
    {
        $defaultRepresentatives = $customers->isEmpty()
            ? [['name' => '', 'email' => '', 'country' => 'JO', 'phone' => '']]
            : [];
        $representatives = $request->old('representatives', $defaultRepresentatives);

        if (! is_array($representatives)) {
            $representatives = $defaultRepresentatives;
        }

        $maxRepresentativeIndex = collect(array_keys($representatives))
            ->filter(fn (int|string $key): bool => is_numeric($key))
            ->map(fn (int|string $key): int => (int) $key)
            ->max();

        $nextRepresentativeIndex = $maxRepresentativeIndex === null ? 0 : $maxRepresentativeIndex + 1;

        return [$representatives, $nextRepresentativeIndex];
    }

    private function resolveInitialStep(Request $request): int
    {
        $errors = $request->hasSession() ? $request->session()->get('errors') : null;
        $errorKeys = collect($errors?->keys() ?? []);

        if ($errorKeys->contains(fn (string $key): bool => in_array($key, ['name', 'location', 'phone_country', 'phone'], true))) {
            return 1;
        }

        if ($errorKeys->contains(fn (string $key): bool => str_starts_with($key, 'employee_ids'))) {
            return 2;
        }

        if ($errorKeys->contains(fn (string $key): bool => str_starts_with($key, 'customer_ids') || str_starts_with($key, 'representatives'))) {
            return 3;
        }

        return 1;
    }

    private function phoneNumberUtil(): PhoneNumberUtil
    {
        return PhoneNumberUtil::getInstance();
    }
}
