<?php

use App\Models\Company;
use App\Models\Contract;
use App\Models\Service;
use App\Models\TechService;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

function salesViewAdmin(): User
{
    $admin = User::factory()->create();
    $admin->assignRole(Role::create(['name' => 'admin']));

    return $admin;
}

it('sends a tech contract with a fallback description and all customers', function () {
    config(['services.customer_care.endpoint' => 'https://customer-care.test/api/sales']);
    Http::preventStrayRequests();
    Http::fake([
        'https://customer-care.test/api/sales' => Http::response(['status' => true], 201),
    ]);

    $admin = salesViewAdmin();
    $company = Company::create([
        'user_id' => $admin->id,
        'name' => 'Tech Company',
        'location' => 'Amman',
        'phone' => '0790000000',
    ]);
    $techService = TechService::create([
        'name' => 'Network Setup',
        'description' => null,
        'price' => 150,
    ]);

    $response = $this->actingAs($admin)->post(route('sales-view.store'), [
        'company_mode' => 'existing',
        'company_id' => $company->id,
        'representatives' => [
            ['name' => 'First Customer', 'email' => 'first-customer@example.com', 'phone' => '0791111111'],
            ['name' => 'Second Customer', 'email' => 'second-customer@example.com', 'phone' => '0792222222'],
        ],
        'type' => 'tech',
        'item_id' => $techService->id,
        'final_price' => 150,
    ]);

    $response->assertRedirect(route('contracts.index'))->assertSessionHasNoErrors();
    Http::assertSent(function (HttpRequest $request) use ($company): bool {
        return $request['company']['uuid'] === $company->uuid
            && Str::isUuid($request['source_contract_uuid'])
            && $request['project']['description'] === 'Network Setup'
            && count($request['users']) === 2;
    });
});

it('allows an employee to access only the sales view navigation', function () {
    $employee = User::factory()->create();
    $employee->assignRole(Role::create(['name' => 'employee']));

    $response = $this->actingAs($employee)->get(route('sales-view.create'));

    $response
        ->assertOk()
        ->assertSee('Sales View')
        ->assertSee('href="'.route('sales-view.create').'"', false)
        ->assertDontSee('href="'.route('dashboard').'"', false)
        ->assertDontSee('href="'.route('user.index').'"', false)
        ->assertDontSee('href="'.route('company.index').'"', false)
        ->assertDontSee('href="'.route('contracts.index').'"', false)
        ->assertDontSee('href="'.route('roles.index').'"', false)
        ->assertDontSee('href="'.route('service-catalog.index').'"', false);
});

it('retries a failed Customer Care handoff without creating another contract', function () {
    $endpoint = 'https://customer-care.test/api/sales';
    config(['services.customer_care.endpoint' => $endpoint]);
    Http::preventStrayRequests();
    Http::fake([$endpoint => Http::sequence()->pushStatus(503)->push(['status' => true], 201)]);

    $admin = salesViewAdmin();
    $company = Company::create([
        'user_id' => $admin->id,
        'name' => 'Tech Company',
        'location' => 'Amman',
        'phone' => '0790000000',
    ]);
    $item = TechService::create(['name' => 'Network Setup', 'price' => 150]);
    $submission = [
        'submission_uuid' => (string) Str::uuid(),
        'company_mode' => 'existing',
        'company_id' => $company->id,
        'representatives' => [
            ['name' => 'Test Representative', 'email' => 'representative@example.com', 'phone' => '0791111111'],
        ],
        'type' => 'tech',
        'item_id' => $item->id,
        'final_price' => 150,
    ];

    $this->actingAs($admin)->post(route('sales-view.store'), $submission)
        ->assertRedirect(route('sales-view.create'))
        ->assertSessionHas('warning');

    $contract = Contract::sole();
    $this->get(route('sales-view.create'))
        ->assertOk()
        ->assertSee(route('sales-view.retry', $contract->id), false);

    $this->post(route('sales-view.retry', $contract->id))
        ->assertRedirect(route('contracts.index'))
        ->assertSessionHas('success');

    $this->post(route('sales-view.store'), $submission)
        ->assertRedirect(route('contracts.index'));

    $this->assertDatabaseCount('contracts', 1);
    $this->assertDatabaseHas('contracts', ['id' => $contract->id, 'customer_care_payload' => null]);
    Http::assertSentCount(2);
    expect(Http::recorded()->map(fn ($exchange) => $exchange[0]['source_contract_uuid'])->all())
        ->toBe([$submission['submission_uuid'], $submission['submission_uuid']]);
});

it('allows an employee to create a contract from the sales view', function () {
    $employee = User::factory()->create();
    $employee->assignRole(Role::create(['name' => 'employee']));
    $company = Company::create([
        'user_id' => $employee->id,
        'name' => 'Employee Company',
        'location' => 'Amman',
        'phone' => '962790000000',
    ]);
    $service = Service::create(['name' => 'Installation', 'price' => 100]);

    $response = $this->actingAs($employee)->post(route('sales-view.store'), [
        'company_mode' => 'existing',
        'company_id' => $company->id,
        'representatives' => [
            [
                'name' => 'Company Representative',
                'email' => 'employee-representative@example.com',
                'country' => 'JO',
                'phone' => '0791234567',
            ],
        ],
        'type' => 'service',
        'item_id' => $service->id,
        'final_price' => 100,
    ]);

    $response
        ->assertRedirect(route('sales-view.create'))
        ->assertSessionHasNoErrors();
    $this->assertDatabaseHas('contracts', [
        'company_id' => $company->id,
        'user_id' => $employee->id,
    ]);
});

it('forbids an employee from an administration page', function (string $routeName) {
    $employee = User::factory()->create();
    $employee->assignRole(Role::create(['name' => 'employee']));

    $response = $this->actingAs($employee)->get(route($routeName));

    $response->assertForbidden();
})->with([
    'dashboard' => 'dashboard',
    'users' => 'user.index',
    'companies' => 'company.index',
    'contracts' => 'contracts.index',
    'roles' => 'roles.index',
    'services' => 'service-catalog.index',
]);

it('does not show a password field in the sales form', function () {
    $admin = salesViewAdmin();

    $response = $this->actingAs($admin)->get(route('sales-view.create'));

    $response
        ->assertOk()
        ->assertDontSee('name="representative_password"', false)
        ->assertSee('+962')
        ->assertSee('United Kingdom (+44)')
        ->assertSee('United States (+1)')
        ->assertSee('inputmode="numeric"', false)
        ->assertSee('pattern="[0-9]+"', false)
        ->assertSee('class="form-input representative-phone"', false)
        ->assertSee('+ Add representative');
});

it('shows only customer users in the representative dropdown', function () {
    $admin = salesViewAdmin();
    $customerRole = Role::create(['name' => 'customer']);
    $customer = User::factory()->create([
        'name' => 'Saved Customer',
        'email' => 'saved-customer@example.com',
        'phone' => '962790000001',
    ]);
    $customer->assignRole($customerRole);
    $employee = User::factory()->create([
        'name' => 'Sales Employee',
        'email' => 'sales-employee@example.com',
    ]);
    $employee->assignRole(Role::create(['name' => 'employee']));

    $response = $this->actingAs($admin)->get(route('sales-view.create'));

    $response
        ->assertOk()
        ->assertSee('Saved Customer — saved-customer@example.com')
        ->assertSee('value="'.$customer->id.'"', false)
        ->assertDontSee('Sales Employee — sales-employee@example.com');
});

it('uses the representative phone number as the hashed password', function () {
    $admin = salesViewAdmin();
    $company = Company::create([
        'user_id' => $admin->id,
        'name' => 'Sales Company',
        'location' => 'Amman',
        'phone' => '0790000000',
    ]);
    $service = Service::create(['name' => 'Installation', 'price' => 100]);

    $response = $this->actingAs($admin)->post(route('sales-view.store'), [
        'company_mode' => 'existing',
        'company_id' => $company->id,
        'representatives' => [
            [
                'name' => 'Company Representative',
                'email' => 'representative@example.com',
                'phone' => '0791234567',
            ],
        ],
        'representative_password' => 'ignored-password',
        'type' => 'service',
        'item_id' => $service->id,
        'final_price' => 100,
    ]);

    $response
        ->assertRedirect(route('contracts.index'))
        ->assertSessionHasNoErrors();
    $representative = User::where('email', 'representative@example.com')->firstOrFail();
    expect($representative->phone)->toBe('962791234567');
    expect(Hash::check('962791234567', $representative->password))->toBeTrue();
    expect(Hash::check('ignored-password', $representative->password))->toBeFalse();
    expect($representative->hasRole('customer'))->toBeTrue();
});

it('requires a representative phone number', function () {
    $admin = salesViewAdmin();
    $company = Company::create([
        'user_id' => $admin->id,
        'name' => 'Sales Company',
        'location' => 'Amman',
        'phone' => '0790000000',
    ]);
    $service = Service::create(['name' => 'Installation', 'price' => 100]);

    $response = $this->actingAs($admin)->post(route('sales-view.store'), [
        'company_mode' => 'existing',
        'company_id' => $company->id,
        'representatives' => [
            [
                'name' => 'Company Representative',
                'email' => 'representative@example.com',
            ],
        ],
        'type' => 'service',
        'item_id' => $service->id,
        'final_price' => 100,
    ]);

    $response->assertSessionHasErrors(['representatives.0.phone']);
    $this->assertDatabaseMissing('users', ['email' => 'representative@example.com']);
});

it('rejects a representative phone containing non-numeric characters', function () {
    $admin = salesViewAdmin();
    $company = Company::create([
        'user_id' => $admin->id,
        'name' => 'Sales Company',
        'location' => 'Amman',
        'phone' => '0790000000',
    ]);
    $service = Service::create(['name' => 'Installation', 'price' => 100]);

    $response = $this->actingAs($admin)->post(route('sales-view.store'), [
        'company_mode' => 'existing',
        'company_id' => $company->id,
        'representatives' => [
            [
                'name' => 'Company Representative',
                'email' => 'representative@example.com',
                'phone' => '79abc123',
            ],
        ],
        'type' => 'service',
        'item_id' => $service->id,
        'final_price' => 100,
    ]);

    $response->assertSessionHasErrors([
        'representatives.0.phone' => 'The representatives.0.phone field format is invalid.',
    ]);
    $this->assertDatabaseMissing('users', ['email' => 'representative@example.com']);
    $this->assertDatabaseCount('contracts', 0);
});

it('creates a new company from the sales form', function () {
    $admin = salesViewAdmin();
    $service = Service::create(['name' => 'Installation', 'price' => 100]);

    $response = $this->actingAs($admin)->post(route('sales-view.store'), [
        'company_mode' => 'new',
        'new_company_name' => 'New Customer Company',
        'new_company_location' => 'Aqaba',
        'new_company_phone' => '0790000011',
        'representatives' => [
            [
                'name' => 'Company Representative',
                'email' => 'representative@example.com',
                'phone' => '0791234567',
            ],
        ],
        'type' => 'service',
        'item_id' => $service->id,
        'final_price' => 100,
    ]);

    $response
        ->assertRedirect(route('contracts.index'))
        ->assertSessionHasNoErrors();
    $this->assertDatabaseHas('companies', [
        'name' => 'New Customer Company',
        'user_id' => $admin->id,
        'location' => 'Aqaba',
        'phone' => '962790000011',
    ]);
    $company = Company::where('name', 'New Customer Company')->firstOrFail();
    $representative = User::where('email', 'representative@example.com')->firstOrFail();
    $this->assertDatabaseHas('company_user', [
        'company_id' => $company->id,
        'user_id' => $representative->id,
    ]);
    $this->assertDatabaseHas('contracts', [
        'company_id' => $company->id,
        'user_id' => $admin->id,
    ]);
});

it('stores company and representative phones using their selected countries', function () {
    $admin = salesViewAdmin();
    $service = Service::create(['name' => 'Installation', 'price' => 100]);

    $response = $this->actingAs($admin)->post(route('sales-view.store'), [
        'company_mode' => 'new',
        'new_company_name' => 'International Customer',
        'new_company_location' => 'London',
        'new_company_country' => 'GB',
        'new_company_phone' => '02079460018',
        'representatives' => [
            [
                'name' => 'US Representative',
                'email' => 'us-representative@example.com',
                'country' => 'US',
                'phone' => '2025550123',
            ],
        ],
        'type' => 'service',
        'item_id' => $service->id,
        'final_price' => 100,
    ]);

    $response
        ->assertRedirect(route('contracts.index'))
        ->assertSessionHasNoErrors();
    $this->assertDatabaseHas('companies', [
        'name' => 'International Customer',
        'phone' => '442079460018',
    ]);
    $representative = User::where('email', 'us-representative@example.com')->firstOrFail();
    expect($representative->phone)->toBe('12025550123');
    expect(Hash::check('12025550123', $representative->password))->toBeTrue();
});

it('rejects a new company phone that belongs to an existing company', function () {
    $admin = salesViewAdmin();
    Company::create([
        'user_id' => $admin->id,
        'name' => 'Existing Company',
        'location' => 'Amman',
        'phone' => '962787133873',
    ]);
    $service = Service::create(['name' => 'Installation', 'price' => 100]);

    $response = $this->actingAs($admin)->post(route('sales-view.store'), [
        'company_mode' => 'new',
        'new_company_name' => 'Duplicate Company',
        'new_company_location' => 'Amman',
        'new_company_phone' => '787133873',
        'representatives' => [
            [
                'name' => 'Company Representative',
                'email' => 'representative@example.com',
                'phone' => '0791234567',
            ],
        ],
        'type' => 'service',
        'item_id' => $service->id,
        'final_price' => 100,
    ]);

    $response->assertSessionHasErrors([
        'new_company_phone' => 'A company with this phone number already exists. Please select the existing company.',
    ]);
    $this->assertDatabaseCount('companies', 1);
    $this->assertDatabaseMissing('companies', ['name' => 'Duplicate Company']);
    $this->assertDatabaseMissing('users', ['email' => 'representative@example.com']);
    $this->assertDatabaseCount('contracts', 0);
});

it('rejects a company phone containing non-numeric characters', function () {
    $admin = salesViewAdmin();
    $service = Service::create(['name' => 'Installation', 'price' => 100]);

    $response = $this->actingAs($admin)->post(route('sales-view.store'), [
        'company_mode' => 'new',
        'new_company_name' => 'Invalid Phone Company',
        'new_company_location' => 'Amman',
        'new_company_phone' => '79abc123',
        'representatives' => [
            [
                'name' => 'Company Representative',
                'email' => 'representative@example.com',
                'phone' => '0791234567',
            ],
        ],
        'type' => 'service',
        'item_id' => $service->id,
        'final_price' => 100,
    ]);

    $response->assertSessionHasErrors([
        'new_company_phone' => 'The new company phone field format is invalid.',
    ]);
    $this->assertDatabaseMissing('companies', ['name' => 'Invalid Phone Company']);
    $this->assertDatabaseMissing('users', ['email' => 'representative@example.com']);
    $this->assertDatabaseCount('contracts', 0);
});

it('requires new company details when adding a company', function () {
    $admin = salesViewAdmin();
    $service = Service::create(['name' => 'Installation', 'price' => 100]);

    $response = $this->actingAs($admin)->post(route('sales-view.store'), [
        'company_mode' => 'new',
        'representatives' => [
            [
                'name' => 'Company Representative',
                'email' => 'representative@example.com',
                'phone' => '0791234567',
            ],
        ],
        'type' => 'service',
        'item_id' => $service->id,
        'final_price' => 100,
    ]);

    $response->assertSessionHasErrors([
        'new_company_name',
        'new_company_location',
        'new_company_phone',
    ]);
    $this->assertDatabaseCount('companies', 0);
    $this->assertDatabaseMissing('users', ['email' => 'representative@example.com']);
});

it('creates and attaches multiple representatives to the company', function () {
    $admin = salesViewAdmin();
    $company = Company::create([
        'user_id' => $admin->id,
        'name' => 'Sales Company',
        'location' => 'Amman',
        'phone' => '0790000000',
    ]);
    $service = Service::create(['name' => 'Installation', 'price' => 100]);

    $response = $this->actingAs($admin)->post(route('sales-view.store'), [
        'company_mode' => 'existing',
        'company_id' => $company->id,
        'representatives' => [
            ['name' => 'First Representative', 'email' => 'first@example.com', 'phone' => '0791111111'],
            ['name' => 'Second Representative', 'email' => 'second@example.com', 'phone' => '0792222222'],
        ],
        'type' => 'service',
        'item_id' => $service->id,
        'final_price' => 100,
    ]);

    $response
        ->assertRedirect(route('contracts.index'))
        ->assertSessionHasNoErrors();
    $firstRepresentative = User::where('email', 'first@example.com')->firstOrFail();
    $secondRepresentative = User::where('email', 'second@example.com')->firstOrFail();
    $this->assertDatabaseHas('company_user', ['company_id' => $company->id, 'user_id' => $firstRepresentative->id]);
    $this->assertDatabaseHas('company_user', ['company_id' => $company->id, 'user_id' => $secondRepresentative->id]);
    expect(Hash::check('962791111111', $firstRepresentative->password))->toBeTrue();
    expect(Hash::check('962792222222', $secondRepresentative->password))->toBeTrue();
});

it('rejects duplicate representative emails', function () {
    $admin = salesViewAdmin();
    $company = Company::create([
        'user_id' => $admin->id,
        'name' => 'Sales Company',
        'location' => 'Amman',
        'phone' => '0790000000',
    ]);
    $service = Service::create(['name' => 'Installation', 'price' => 100]);

    $response = $this->actingAs($admin)->post(route('sales-view.store'), [
        'company_mode' => 'existing',
        'company_id' => $company->id,
        'representatives' => [
            ['name' => 'First Representative', 'email' => 'same@example.com', 'phone' => '0791111111'],
            ['name' => 'Second Representative', 'email' => 'same@example.com', 'phone' => '0792222222'],
        ],
        'type' => 'service',
        'item_id' => $service->id,
        'final_price' => 100,
    ]);

    $response->assertSessionHasErrors(['representatives.0.email', 'representatives.1.email']);
    $this->assertDatabaseMissing('users', ['email' => 'same@example.com']);
    $this->assertDatabaseCount('contracts', 0);
});

it('rolls back the transaction and returns an error when contract creation fails', function () {
    $admin = salesViewAdmin();
    $company = Company::create([
        'user_id' => $admin->id,
        'name' => 'Sales Company',
        'location' => 'Amman',
        'phone' => '0790000000',
    ]);

    $response = $this
        ->actingAs($admin)
        ->from(route('sales-view.create'))
        ->post(route('sales-view.store'), [
            'company_mode' => 'existing',
            'company_id' => $company->id,
            'representatives' => [
                ['name' => 'Company Representative', 'email' => 'representative@example.com', 'phone' => '0791234567'],
            ],
            'type' => 'service',
            'item_id' => 999,
            'final_price' => 100,
        ]);

    $response
        ->assertRedirect(route('sales-view.create'))
        ->assertSessionHas('error', 'Unable to create the sales contract. Please try again.');
    $this->assertDatabaseMissing('users', ['email' => 'representative@example.com']);
    $this->assertDatabaseCount('contracts', 0);
});

it('sets the sales view exit link based on user role', function (string $roleName, string $expectedRoute) {
    $user = User::factory()->create();
    $user->assignRole(Role::firstOrCreate(['name' => $roleName]));

    $response = $this->actingAs($user)->get(route('sales-view.create'));

    $response
        ->assertOk()
        ->assertSee('<a href="'.route($expectedRoute).'" class="sales-close"', false);
})->with([
    'admin' => ['admin', 'contracts.index'],
    'employee' => ['employee', 'sales-view.create'],
]);

it('restores old representatives on the sales view form after validation fails', function () {
    $admin = salesViewAdmin();

    $response = $this
        ->actingAs($admin)
        ->from(route('sales-view.create'))
        ->followingRedirects()
        ->post(route('sales-view.store'), [
            'company_mode' => 'existing',
            'representatives' => [
                ['name' => 'First Rep', 'email' => 'first@example.com', 'country' => 'JO', 'phone' => '0791111111'],
                ['name' => 'Second Rep', 'email' => 'second@example.com', 'country' => 'JO', 'phone' => '0792222222'],
            ],
            'type' => 'service',
            'final_price' => 100,
        ]);

    $response
        ->assertOk()
        ->assertSee('value="First Rep"', false)
        ->assertSee('value="Second Rep"', false)
        ->assertSee('let representativeIndex = 2;', false);
});
