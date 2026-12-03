<?php

use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

function createAdminUser(): User
{
    $adminRole = Role::firstOrCreate(['name' => 'admin']);
    $admin = User::factory()->create(['name' => 'System Admin', 'email' => 'admin@example.com']);
    $admin->assignRole($adminRole);

    return $admin;
}

it('shows only employee users in step two and customer users in step three', function () {
    $admin = createAdminUser();
    $employeeRole = Role::firstOrCreate(['name' => 'employee']);
    $customerRole = Role::firstOrCreate(['name' => 'customer']);

    $salesEmployee = User::factory()->create([
        'name' => 'Sales Rep Ali',
        'email' => 'ali.sales@example.com',
    ]);
    $salesEmployee->assignRole($employeeRole);

    $customerUser = User::factory()->create([
        'name' => 'Client Rep Mona',
        'email' => 'mona.client@example.com',
        'phone' => '962791111111',
    ]);
    $customerUser->assignRole($customerRole);

    $response = $this->actingAs($admin)->get(route('company.create'));

    $response
        ->assertOk()
        ->assertSee('Company Info')
        ->assertSee('Sales Employees')
        ->assertSee('Representatives')
        ->assertSee('name="employee_ids[]"', false)
        ->assertSee('name="customer_ids[]"', false)
        ->assertSee('Sales Rep Ali')
        ->assertSee('Client Rep Mona')
        ->assertDontSee('admin@example.com');

    $content = $response->getContent();
    $employeePickerStart = strpos($content, 'id="employee_ids"');
    $customerPickerStart = strpos($content, 'id="customer_ids"');
    $employeeSection = substr($content, $employeePickerStart, $customerPickerStart - $employeePickerStart);
    $customerSection = substr($content, $customerPickerStart);

    expect($employeeSection)->toContain('Sales Rep Ali')
        ->and($employeeSection)->not->toContain('Client Rep Mona')
        ->and($employeeSection)->not->toContain('System Admin')
        ->and($customerSection)->toContain('Client Rep Mona')
        ->and($customerSection)->not->toContain('Sales Rep Ali')
        ->and($customerSection)->not->toContain('System Admin');
});

it('forbids non-administrators from creating companies', function () {
    $employeeRole = Role::firstOrCreate(['name' => 'employee']);
    $employee = User::factory()->create();
    $employee->assignRole($employeeRole);

    $this->actingAs($employee)->get(route('company.create'))->assertForbidden();
    $this->actingAs($employee)->post(route('company.store'), [])->assertForbidden();
});

it('creates a company with required employees and existing customers using pivot types', function () {
    $admin = createAdminUser();
    $employeeRole = Role::firstOrCreate(['name' => 'employee']);
    $customerRole = Role::firstOrCreate(['name' => 'customer']);

    $firstEmployee = User::factory()->create();
    $firstEmployee->assignRole($employeeRole);
    $secondEmployee = User::factory()->create();
    $secondEmployee->assignRole($employeeRole);

    $customer = User::factory()->create();
    $customer->assignRole($customerRole);

    $response = $this->actingAs($admin)->post(route('company.store'), [
        'name' => 'Wizard Company',
        'location' => 'Amman',
        'phone_country' => 'JO',
        'phone' => '0790000010',
        'employee_ids' => [$firstEmployee->id, $secondEmployee->id],
        'customer_ids' => [$customer->id],
    ]);

    $response
        ->assertRedirect(route('company.index'))
        ->assertSessionHas('success');

    $company = Company::where('name', 'Wizard Company')->firstOrFail();

    $this->assertDatabaseHas('companies', [
        'id' => $company->id,
        'location' => 'Amman',
        'phone' => '962790000010',
    ]);
    $this->assertDatabaseHas('company_user', [
        'company_id' => $company->id,
        'user_id' => $firstEmployee->id,
        'type' => 'employee',
    ]);
    $this->assertDatabaseHas('company_user', [
        'company_id' => $company->id,
        'user_id' => $secondEmployee->id,
        'type' => 'employee',
    ]);
    $this->assertDatabaseHas('company_user', [
        'company_id' => $company->id,
        'user_id' => $customer->id,
        'type' => 'customer',
    ]);

    expect($company->employees()->pluck('users.id')->all())
        ->toEqualCanonicalizing([$firstEmployee->id, $secondEmployee->id])
        ->and($company->representatives()->pluck('users.id')->all())
        ->toBe([$customer->id]);
});

it('creates new representative users with the customer role alongside existing customers', function () {
    $admin = createAdminUser();
    $employeeRole = Role::firstOrCreate(['name' => 'employee']);
    $customerRole = Role::firstOrCreate(['name' => 'customer']);

    $employee = User::factory()->create();
    $employee->assignRole($employeeRole);

    $existingCustomer = User::factory()->create();
    $existingCustomer->assignRole($customerRole);

    $response = $this->actingAs($admin)->post(route('company.store'), [
        'name' => 'Mixed Representatives Co',
        'location' => 'Irbid',
        'phone_country' => 'JO',
        'phone' => '0790000020',
        'employee_ids' => [$employee->id],
        'customer_ids' => [$existingCustomer->id],
        'representatives' => [
            [
                'name' => 'New Representative',
                'email' => 'new.rep@example.com',
                'country' => 'JO',
                'phone' => '0791234567',
            ],
        ],
    ]);

    $response
        ->assertRedirect(route('company.index'))
        ->assertSessionHasNoErrors();

    $company = Company::where('name', 'Mixed Representatives Co')->firstOrFail();
    $newCustomer = User::where('email', 'new.rep@example.com')->firstOrFail();

    expect($newCustomer->phone)->toBe('962791234567')
        ->and(Hash::check('962791234567', $newCustomer->password))->toBeTrue()
        ->and($newCustomer->hasRole('customer'))->toBeTrue();

    $this->assertDatabaseHas('company_user', [
        'company_id' => $company->id,
        'user_id' => $employee->id,
        'type' => 'employee',
    ]);
    $this->assertDatabaseHas('company_user', [
        'company_id' => $company->id,
        'user_id' => $existingCustomer->id,
        'type' => 'customer',
    ]);
    $this->assertDatabaseHas('company_user', [
        'company_id' => $company->id,
        'user_id' => $newCustomer->id,
        'type' => 'customer',
    ]);
});

it('creates a company when only newly added representatives are provided in step three', function () {
    $admin = createAdminUser();
    $employee = User::factory()->create();
    $employee->assignRole(Role::firstOrCreate(['name' => 'employee']));

    $response = $this->actingAs($admin)->post(route('company.store'), [
        'name' => 'Fresh Client Co',
        'location' => 'Aqaba',
        'phone_country' => 'GB',
        'phone' => '02079460018',
        'employee_ids' => [$employee->id],
        'representatives' => [
            [
                'name' => 'UK Rep',
                'email' => 'uk.rep@example.com',
                'country' => 'GB',
                'phone' => '02079460019',
            ],
        ],
    ]);

    $response
        ->assertRedirect(route('company.index'))
        ->assertSessionHasNoErrors();

    $company = Company::where('name', 'Fresh Client Co')->firstOrFail();
    $newCustomer = User::where('email', 'uk.rep@example.com')->firstOrFail();

    expect($company->phone)->toBe('442079460018')
        ->and($newCustomer->phone)->toBe('442079460019');

    $this->assertDatabaseHas('company_user', [
        'company_id' => $company->id,
        'user_id' => $newCustomer->id,
        'type' => 'customer',
    ]);
});

it('requires at least one sales employee and at least one representative', function () {
    $admin = createAdminUser();

    $response = $this
        ->actingAs($admin)
        ->from(route('company.create'))
        ->post(route('company.store'), [
            'name' => 'Incomplete Company',
            'location' => 'Amman',
            'phone_country' => 'JO',
            'phone' => '0790000030',
        ]);

    $response
        ->assertRedirect(route('company.create'))
        ->assertSessionHasErrors([
            'employee_ids' => 'Please select at least one sales employee.',
            'customer_ids' => 'Please select at least one existing customer or add a new representative.',
            'representatives' => 'Please select at least one existing customer or add a new representative.',
        ]);

    $this->assertDatabaseCount('companies', 0);
});

it('rejects users whose roles do not match employee or customer requirements', function () {
    $admin = createAdminUser();
    $employeeRole = Role::firstOrCreate(['name' => 'employee']);
    $customerRole = Role::firstOrCreate(['name' => 'customer']);

    $employee = User::factory()->create();
    $employee->assignRole($employeeRole);

    $customer = User::factory()->create();
    $customer->assignRole($customerRole);

    $response = $this
        ->actingAs($admin)
        ->from(route('company.create'))
        ->post(route('company.store'), [
            'name' => 'Role Mismatch Co',
            'location' => 'Amman',
            'phone_country' => 'JO',
            'phone' => '0790000040',
            'employee_ids' => [$customer->id],
            'customer_ids' => [$employee->id],
        ]);

    $response
        ->assertRedirect(route('company.create'))
        ->assertSessionHasErrors([
            'employee_ids.0' => 'The selected user must have the employee role.',
            'customer_ids.0' => 'The selected user must have the customer role.',
        ]);

    $this->assertDatabaseCount('companies', 0);
});

it('rejects new representative users with an existing email or phone number', function () {
    $admin = createAdminUser();
    $employee = User::factory()->create();
    $employee->assignRole(Role::firstOrCreate(['name' => 'employee']));

    User::factory()->create([
        'email' => 'taken@example.com',
        'phone' => '962795555555',
    ]);

    $response = $this
        ->actingAs($admin)
        ->from(route('company.create'))
        ->post(route('company.store'), [
            'name' => 'Duplicate Rep Co',
            'location' => 'Amman',
            'phone_country' => 'JO',
            'phone' => '0790000050',
            'employee_ids' => [$employee->id],
            'representatives' => [
                [
                    'name' => 'Duplicate User',
                    'email' => 'taken@example.com',
                    'country' => 'JO',
                    'phone' => '0795555555',
                ],
            ],
        ]);

    $response
        ->assertRedirect(route('company.create'))
        ->assertSessionHasErrors([
            'representatives.0.email',
            'representatives.0.phone' => 'A user with this phone number already exists.',
        ]);

    $this->assertDatabaseCount('companies', 0);
});

it('separates sales employees and company representatives on the company show page', function () {
    $admin = createAdminUser();
    $employeeRole = Role::firstOrCreate(['name' => 'employee']);
    $customerRole = Role::firstOrCreate(['name' => 'customer']);

    $salesEmployee = User::factory()->create([
        'name' => 'Tariq Sales',
        'email' => 'tariq.sales@example.com',
    ]);
    $salesEmployee->assignRole($employeeRole);

    $representative = User::factory()->create([
        'name' => 'Laila Representative',
        'email' => 'laila.rep@example.com',
        'phone' => '962796666666',
    ]);
    $representative->assignRole($customerRole);

    $company = Company::create([
        'user_id' => $admin->id,
        'name' => 'Profile Test Co',
        'location' => 'Amman',
        'phone' => '962790000060',
    ]);

    $company->users()->sync([
        $salesEmployee->id => ['type' => 'employee'],
        $representative->id => ['type' => 'customer'],
    ]);

    $response = $this->actingAs($admin)->get(route('company.show', $company->id));

    $response
        ->assertOk()
        ->assertSee('Sales Employees')
        ->assertSee('Company Representatives')
        ->assertSee('1 assigned')
        ->assertSee('1 representatives');

    $content = $response->getContent();
    $employeesSectionStart = strpos($content, '<h2>Sales Employees</h2>');
    $representativesSectionStart = strpos($content, '<h2>Company Representatives</h2>');
    $contractsSectionStart = strpos($content, '<h2>Company Contracts</h2>');

    $employeesSection = substr($content, $employeesSectionStart, $representativesSectionStart - $employeesSectionStart);
    $representativesSection = substr($content, $representativesSectionStart, $contractsSectionStart - $representativesSectionStart);

    expect($employeesSection)->toContain('Tariq Sales')
        ->and($employeesSection)->not->toContain('Laila Representative')
        ->and($representativesSection)->toContain('Laila Representative')
        ->and($representativesSection)->not->toContain('Tariq Sales');
});

it('falls back to user roles when company user pivot type is null on show page', function () {
    $admin = createAdminUser();
    $employeeRole = Role::firstOrCreate(['name' => 'employee']);
    $customerRole = Role::firstOrCreate(['name' => 'customer']);

    $legacyEmployee = User::factory()->create(['name' => 'Legacy Employee']);
    $legacyEmployee->assignRole($employeeRole);

    $legacyCustomer = User::factory()->create(['name' => 'Legacy Representative']);
    $legacyCustomer->assignRole($customerRole);

    $company = Company::create([
        'user_id' => $admin->id,
        'name' => 'Legacy Pivot Co',
        'location' => 'Zarqa',
        'phone' => '962790000061',
    ]);

    $company->users()->attach([$legacyEmployee->id, $legacyCustomer->id]);

    $response = $this->actingAs($admin)->get(route('company.show', $company->id));

    $response->assertOk();

    $content = $response->getContent();
    $employeesSectionStart = strpos($content, '<h2>Sales Employees</h2>');
    $representativesSectionStart = strpos($content, '<h2>Company Representatives</h2>');
    $contractsSectionStart = strpos($content, '<h2>Company Contracts</h2>');

    $employeesSection = substr($content, $employeesSectionStart, $representativesSectionStart - $employeesSectionStart);
    $representativesSection = substr($content, $representativesSectionStart, $contractsSectionStart - $representativesSectionStart);

    expect($employeesSection)->toContain('Legacy Employee')
        ->and($employeesSection)->not->toContain('Legacy Representative')
        ->and($representativesSection)->toContain('Legacy Representative')
        ->and($representativesSection)->not->toContain('Legacy Employee');
});
