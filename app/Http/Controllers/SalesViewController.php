<?php

namespace App\Http\Controllers;

use App\Http\Requests\SalesManagementRequest;
use App\Models\Company;
use App\Models\Contract;
use App\Models\Service;
use App\Models\TechService;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\View\View;
use libphonenumber\PhoneNumberUtil;
use Locale;
use RuntimeException;
use Spatie\Permission\Models\Role;
use Throwable;

class SalesViewController extends Controller
{
    public function create(Request $request): View
    {
        return view('sales-view.create', [
            'companies' => Company::orderBy('name')->get(),
            'users' => User::orderBy('name')->get(),
            'customers' => User::whereHas('roles', fn ($query) => $query->where('name', 'customer'))
                ->orderBy('name')
                ->get(['id', 'name', 'email', 'phone']),
            'countries' => $this->countries(),
            'salesViewExitUrl' => route($this->exitRouteName($request->user())),
            'representatives' => $this->initialRepresentatives($request),
            'submissionUuid' => (string) Str::uuid(),
            'pendingHandoffs' => Contract::query()
                ->where('user_id', $request->user()->id)
                ->whereNotNull('customer_care_payload')
                ->latest('id')
                ->get(['id']),
        ]);
    }

    public function items(Request $request): JsonResponse
    {
        $model = $request->string('type')->toString() === 'tech' ? TechService::class : Service::class;

        return response()->json($model::query()->orderBy('name')->get(['id', 'name', 'price', 'description']));
    }

    public function store(SalesManagementRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $submissionUuid = $validated['submission_uuid'] ?? (string) Str::uuid();
        $existingSubmission = Contract::query()
            ->where('submission_uuid', $submissionUuid)
            ->where('user_id', $request->user()->id);

        if ($contract = $existingSubmission->first()) {
            return $this->finishSubmission($request, $contract);
        }

        if ($validated['company_mode'] === 'new') {
            $validated['new_company_phone'] = $request->formatPhoneNumber(
                $validated['new_company_phone'],
                $validated['new_company_country'],
            );
        }

        foreach ($validated['representatives'] as $index => $representative) {
            $validated['representatives'][$index]['phone'] = $request->formatPhoneNumber(
                $representative['phone'],
                $representative['country'],
            );
        }

        try {
            $contract = DB::transaction(function () use ($validated, $request, $submissionUuid): Contract {
                $customerRole = Role::findOrCreate('customer');

                if ($validated['company_mode'] === 'new') {
                    $company = Company::firstOrCreate(
                        [
                            'phone' => $validated['new_company_phone'],
                        ],
                        [
                            'name' => $validated['new_company_name'],
                            'location' => $validated['new_company_location'],
                            'user_id' => auth()->id(),
                        ],
                    );
                } else {
                    $company = Company::findOrFail($validated['company_id']);
                }

                if (empty($company->uuid)) {
                    $company->forceFill([
                        'uuid' => (string) Str::uuid(),
                    ])->save();
                }

                $userIds = [];
                $customers = [];

                foreach ($validated['representatives'] as $representative) {
                    $customer = $request->findUserByPhone($representative['phone'])
                        ?? User::where('email', $representative['email'])->first();

                    if ($customer === null) {
                        $customer = User::create([
                            'name' => $representative['name'],
                            'email' => $representative['email'],
                            'phone' => $representative['phone'],
                            'password' => Hash::make($representative['phone']),
                        ]);
                    }

                    if (empty($customer->uuid) || empty($customer->phone)) {
                        $customer->forceFill([
                            'uuid' => $customer->uuid ?: Str::uuid()->toString(),
                            'phone' => $customer->phone ?: $representative['phone'],
                        ])->save();
                    }

                    $customer->assignRole($customerRole);
                    $userIds[] = $customer->id;
                    $customers[] = $customer;
                }

                $company->users()->syncWithoutDetaching($userIds);

                $contract = Contract::create([
                    'type' => $validated['type'],
                    'final_price' => $validated['final_price'],
                    'status' => 'draft',
                    'description' => $validated['description'] ?? null,
                    'user_id' => auth()->id(),
                    'company_id' => $company->id,
                    'submission_uuid' => $submissionUuid,
                ]);

                $itemClass = $validated['type'] === 'tech'
                    ? TechService::class
                    : Service::class;

                $item = $itemClass::findOrFail($validated['item_id']);

                $contract->contractDetails()->create([
                    'item_type' => $itemClass,
                    'item_id' => $item->id,
                    'description' => $item->description,
                    'quantity' => 1,
                    'price' => $item->price,
                ]);

                if (! empty($validated['note'])) {
                    $contract->contractNotes()->create([
                        'note' => strip_tags(
                            trim($validated['note']),
                            '<p><br><strong><em><ul><ol><li><h1><h2><h3>',
                        ),
                    ]);
                }

                if ($validated['type'] === 'tech') {
                    $description = $contract->description ?: ($item->description ?: $item->name);
                    $contract->customer_care_payload = [
                        'source_contract_uuid' => $submissionUuid,
                        'company' => [
                            'uuid' => $company->uuid,
                            'name' => $company->name,
                            'location' => $company->location,
                            'phone' => $company->phone,
                        ],
                        'project' => [
                            'name' => $item->name,
                            'description' => Str::limit($description, 255, ''),
                            'notes' => $validated['note'] ?? null,
                            'type' => 'tech',
                        ],
                        'users' => array_map(
                            fn (User $customer): array => [
                                'uuid' => $customer->uuid,
                                'name' => $customer->name,
                                'email' => $customer->email,
                                'phone' => $customer->phone,
                            ],
                            $customers
                        ),
                    ];
                    $contract->save();
                }

                return $contract;
            });
        } catch (Throwable $exception) {
            if ($contract = $existingSubmission->first()) {
                return $this->finishSubmission($request, $contract);
            }

            report($exception);

            return back()
                ->withInput()
                ->with('error', 'Unable to create the sales contract. Please try again.');
        }

        return $this->finishSubmission($request, $contract);
    }

    public function retryCustomerCare(Request $request, int $id): RedirectResponse
    {
        $contract = Contract::query()->findOrFail($id);
        abort_unless($request->user()->hasRole('admin') || (int) $contract->user_id === $request->user()->id, 403);

        return $this->finishSubmission($request, $contract, 'Customer Care handoff is complete.');
    }

    private function finishSubmission(Request $request, Contract $contract, string $message = 'Sales contract created successfully.'): RedirectResponse
    {
        if ($contract->customer_care_payload !== null) {
            try {
                $response = Http::acceptJson()
                    ->connectTimeout(3)
                    ->timeout(10)
                    ->post(config('services.customer_care.endpoint'), $contract->customer_care_payload);

                if (! $response->successful() || $response->json('status') !== true) {
                    throw new RuntimeException('Customer Care did not confirm the handoff.');
                }

                $contract->customer_care_payload = null;
                $contract->save();
            } catch (Throwable $exception) {
                report($exception);

                return redirect()->route('sales-view.create')
                    ->with('warning', 'The contract was saved, but Customer Care did not confirm the handoff. Retry below without creating a new contract.');
            }
        }

        return redirect()->route($this->exitRouteName($request->user()))->with('success', $message);
    }

    private function exitRouteName(?User $user): string
    {
        return $user?->hasRole('employee') && ! $user->hasRole('admin')
            ? 'sales-view.create'
            : 'contracts.index';
    }

    /**
     * @return array<int|string, array<string, mixed>>
     */
    private function initialRepresentatives(Request $request): array
    {
        $defaultRepresentatives = [['name' => '', 'email' => '', 'phone' => '']];
        $representatives = $request->old('representatives', $defaultRepresentatives);

        if (! is_array($representatives) || $representatives === []) {
            return $defaultRepresentatives;
        }

        return $representatives;
    }

    /**
     * @return array<int, array{region: string, name: string, calling_code: int}>
     */
    private function countries(): array
    {
        $phoneNumberUtil = PhoneNumberUtil::getInstance();
        $countries = [];

        foreach ($phoneNumberUtil->getSupportedRegions() as $region) {
            $countries[] = [
                'region' => $region,
                'name' => Locale::getDisplayRegion('-'.$region, 'en') ?: $region,
                'calling_code' => $phoneNumberUtil->getCountryCodeForRegion($region),
            ];
        }

        usort($countries, fn (array $first, array $second): int => $first['name'] <=> $second['name']);

        return $countries;
    }
}
