<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Models\User;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use libphonenumber\PhoneNumberUtil;
use Locale;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    /**
     * Display a listing of the users.
     */
    public function index(): View
    {
        $users = User::with('roles')->latest()->paginate(10);

        return view('users.index', compact('users'));
    }

    /**
     * Display the specified user.
     */
    public function show($id): View
    {
        $user = User::findOrFail($id);

        return view('users.show', compact('user'));
    }

    /**
     * Show the form for creating a new user.
     */
    public function create(): View
    {
        $roles = Role::all();
        $countries = $this->countries();

        return view('users.create', compact('roles', 'countries'));
    }

    /**
     * Store a newly created user in storage.
     */
    // public function store(Request $request): RedirectResponse
    // {
    //     $request->merge([
    //         'phone_country' => strtoupper((string) $request->input('phone_country', 'JO')),
    //     ]);

    //     $validated = $request->validate([
    //         'name' => ['required', 'string', 'max:255'],
    //         'email' => ['required', 'email', 'max:255', 'unique:users,email'],
    //         'phone_country' => ['required_with:phone', 'nullable', 'string', Rule::in($this->phoneNumberUtil()->getSupportedRegions())],
    //         'phone' => [
    //             'nullable',
    //             'string',
    //             'regex:/^\d+$/',
    //             'max:20',
    //             function (string $attribute, mixed $value, Closure $fail) use ($request): void {
    //                 if ($value === null || $value === '') {
    //                     return;
    //                 }

    //                 if (! $this->isValidPhoneNumber((string) $value, (string) $request->input('phone_country', 'JO'))) {
    //                     $fail('The user phone number is not valid for the selected country.');
    //                 }
    //             },
    //         ],
    //         'password' => ['required', 'confirmed', Password::defaults()],
    //         'role' => ['required', 'exists:roles,name'],
    //     ]);

    //     $phone = empty($validated['phone'])
    //         ? null
    //         : $this->formatPhoneNumber($validated['phone'], $validated['phone_country']);

    //     $user = User::create([
    //         'name' => $validated['name'],
    //         'email' => $validated['email'],
    //         'phone' => $phone,
    //         'password' => Hash::make($validated['password']),
    //     ]);

    //     $user->assignRole($validated['role']);

    //     return redirect()->route('users.index')
    //         ->with('success', 'User created successfully.');
    // }

    public function store(StoreUserRequest $request): RedirectResponse
    {

        $validated = $request->validated();
        $phone = empty($validated['phone'])
            ? null
            : $request->formatPhoneNumber($validated['phone'], $validated['phone_country']);
        $user = User::create([

            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $phone,
            'password' => Hash::make($validated['password']),
        ]);
        $user->assignRole($validated['role']);

        return redirect()->route('user.index')->with('success', 'User created successfully.');

    }

    /**
     * Show the form for editing the specified user.
     */
    public function edit($id): View
    {
        $user = User::findOrFail($id);
        $roles = Role::all();
        $userRole = $user->roles->first()?->name;

        return view('users.edit', compact('user', 'roles', 'userRole'));
    }

    /**
     * Update the specified user in storage.
     */
    public function update(Request $request, $id): RedirectResponse
    {
        $user = User::findOrFail($id);
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,'.$user->id],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['nullable', 'confirmed', Password::defaults()],
            'role' => ['required', 'exists:roles,name'],
        ]);

        $user->update([
            'name' => $request->name,
            'email' => $request->email,
            'phone' => $request->phone,
        ]);

        if ($request->filled('password')) {
            $user->update(['password' => Hash::make($request->password)]);
        }

        $user->syncRoles([$request->role]);

        return redirect()->route('user.index')
            ->with('success', 'User updated successfully.');
    }

    /**
     * Remove the specified user from storage.
     */
    public function destroy($id): RedirectResponse
    {
        $user = User::findOrFail($id);
        if (auth()->id() === $user->id) {
            return redirect()->route('user.index')
                ->with('error', 'You cannot delete your own account.');
        }

        $user->delete();

        return redirect()->route('user.index')
            ->with('success', 'User deleted successfully.');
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

    private function phoneNumberUtil(): PhoneNumberUtil
    {
        return PhoneNumberUtil::getInstance();
    }
}
