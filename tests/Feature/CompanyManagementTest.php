<?php

use App\Models\Company;
use App\Models\Contract;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

it('shows all companies as cards to an administrator', function () {
    $adminRole = Role::create(['name' => 'admin']);
    $admin = User::factory()->create();
    $admin->assignRole($adminRole);
    $salesEmployee = User::factory()->create(['name' => 'Sales Employee']);
    $company = Company::create([
        'user_id' => $admin->id,
        'name' => 'Acme Company',
        'location' => 'Amman',
        'phone' => '0790000001',
    ]);
    $company->users()->attach($salesEmployee);

    $response = $this->actingAs($admin)->get(route('company.index'));

    $response
        ->assertOk()
        ->assertSee('Companies Management')
        ->assertSee('Acme Company')
        ->assertSee('Amman')
        ->assertSee('0790000001')
        ->assertSee('Sales Employee')
        ->assertSee(route('company.show', $company->id))
        ->assertDontSee('title="Edit company"', false)
        ->assertDontSee('title="Delete company"', false);
});

it('shows company details when its card is opened', function () {
    $adminRole = Role::create(['name' => 'admin']);
    $admin = User::factory()->create();
    $admin->assignRole($adminRole);
    $salesEmployee = User::factory()->create(['name' => 'Assigned Employee']);
    $company = Company::create([
        'user_id' => $admin->id,
        'name' => 'Details Company',
        'location' => 'Aqaba',
        'phone' => '0790000007',
    ]);
    $company->users()->attach($salesEmployee);
    Contract::create([
        'type' => 'tech',
        'final_price' => 750,
        'status' => 'draft',
        'user_id' => $salesEmployee->id,
        'company_id' => $company->id,
    ]);

    $response = $this->actingAs($admin)->get(route('company.show', $company->id));

    $response
        ->assertOk()
        ->assertSee('Details Company')
        ->assertSee('Aqaba')
        ->assertSee('0790000007')
        ->assertSee('Assigned Employee')
        ->assertSee('750.00')
        ->assertSee('Edit Company')
        ->assertSee('Delete Company')
        ->assertSee('value="DELETE"', false);
});

it('redirects guests away from company management', function () {
    $response = $this->get(route('company.index'));

    $response->assertRedirect(route('login'));
});

it('forbids non-administrators from company management', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('company.index'));

    $response->assertForbidden();
});

it('creates a company and assigns sales employees', function () {
    $adminRole = Role::create(['name' => 'admin']);
    $admin = User::factory()->create();
    $admin->assignRole($adminRole);
    $firstEmployee = User::factory()->create();
    $secondEmployee = User::factory()->create();
    $employeeRole = Role::create(['name' => 'employee']);
    $firstEmployee->assignRole($employeeRole);
    $secondEmployee->assignRole($employeeRole);
    $customer = User::factory()->create();
    $customer->assignRole(Role::create(['name' => 'customer']));

    $response = $this->actingAs($admin)->post(route('company.store'), [
        'name' => 'New Company',
        'location' => 'Zarqa',
        'phone_country' => 'JO',
        'phone' => '0790000002',
        'employee_ids' => [$firstEmployee->id, $secondEmployee->id],
        'customer_ids' => [$customer->id],
    ]);

    $response
        ->assertRedirect(route('company.index'))
        ->assertSessionHas('success');
    $company = Company::where('name', 'New Company')->firstOrFail();
    $this->assertDatabaseHas('companies', [
        'id' => $company->id,
        'location' => 'Zarqa',
        'phone' => '962790000002',
    ]);
    $this->assertDatabaseHas('company_user', ['company_id' => $company->id, 'user_id' => $firstEmployee->id]);
    $this->assertDatabaseHas('company_user', ['company_id' => $company->id, 'user_id' => $secondEmployee->id]);
    $this->assertDatabaseHas('company_user', ['company_id' => $company->id, 'user_id' => $customer->id, 'type' => 'customer']);
});

it('shows international phone and employee controls on the create company form', function () {
    $adminRole = Role::create(['name' => 'admin']);
    $admin = User::factory()->create();
    $admin->assignRole($adminRole);
    $employee = User::factory()->create(['name' => 'Sales Employee']);
    $employee->assignRole(Role::create(['name' => 'employee']));

    $response = $this->actingAs($admin)->get(route('company.create'));

    $response
        ->assertOk()
        ->assertSee('United Kingdom (+44)')
        ->assertSee('name="phone_country"', false)
        ->assertSee('type="checkbox" name="employee_ids[]"', false)
        ->assertSee('Sales Employee');
});

it('rejects invalid company data', function () {
    $adminRole = Role::create(['name' => 'admin']);
    $admin = User::factory()->create();
    $admin->assignRole($adminRole);

    $response = $this
        ->actingAs($admin)
        ->from(route('company.create'))
        ->post(route('company.store'), [
            'name' => '',
            'location' => '',
            'phone' => '',
            'employee_ids' => [999999],
        ]);

    $response
        ->assertRedirect(route('company.create'))
        ->assertSessionHasErrors(['name', 'location', 'phone', 'employee_ids.0']);
    $this->assertDatabaseCount('companies', 0);
});

it('updates a company and synchronizes sales employees', function () {
    $adminRole = Role::create(['name' => 'admin']);
    $admin = User::factory()->create();
    $admin->assignRole($adminRole);
    $previousEmployee = User::factory()->create();
    $newEmployee = User::factory()->create();
    $company = Company::create([
        'user_id' => $admin->id,
        'name' => 'Old Company',
        'location' => 'Amman',
        'phone' => '0790000003',
    ]);
    $company->users()->attach($previousEmployee);

    $response = $this->actingAs($admin)->put(route('company.update', $company->id), [
        'name' => 'Updated Company',
        'location' => 'Irbid',
        'phone' => '0790000004',
        'user_ids' => [$newEmployee->id],
    ]);

    $response
        ->assertRedirect(route('company.index'))
        ->assertSessionHas('success');
    $this->assertDatabaseHas('companies', [
        'id' => $company->id,
        'name' => 'Updated Company',
        'location' => 'Irbid',
        'phone' => '0790000004',
    ]);
    $this->assertDatabaseMissing('company_user', ['company_id' => $company->id, 'user_id' => $previousEmployee->id]);
    $this->assertDatabaseHas('company_user', ['company_id' => $company->id, 'user_id' => $newEmployee->id]);
});

it('deletes a company without contracts', function () {
    $adminRole = Role::create(['name' => 'admin']);
    $admin = User::factory()->create();
    $admin->assignRole($adminRole);
    $company = Company::create([
        'user_id' => $admin->id,
        'name' => 'Unused Company',
        'location' => 'Amman',
        'phone' => '0790000005',
    ]);

    $response = $this->actingAs($admin)->delete(route('company.destroy', $company->id));

    $response
        ->assertRedirect(route('company.index'))
        ->assertSessionHas('success');
    $this->assertModelMissing($company);
});

it('keeps a company that already has contracts', function () {
    $adminRole = Role::create(['name' => 'admin']);
    $admin = User::factory()->create();
    $admin->assignRole($adminRole);
    $company = Company::create([
        'user_id' => $admin->id,
        'name' => 'Contract Company',
        'location' => 'Amman',
        'phone' => '0790000006',
    ]);
    Contract::create([
        'type' => 'service',
        'final_price' => 100,
        'status' => 'draft',
        'user_id' => $admin->id,
        'company_id' => $company->id,
    ]);

    $response = $this->actingAs($admin)->delete(route('company.destroy', $company->id));

    $response
        ->assertRedirect(route('company.index'))
        ->assertSessionHas('error');
    $this->assertModelExists($company);
});
