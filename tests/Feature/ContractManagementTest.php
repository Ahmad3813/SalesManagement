<?php

use App\Models\Company;
use App\Models\Contract;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

function contractAdmin(): User
{
    $admin = User::factory()->create();
    $admin->assignRole(Role::create(['name' => 'admin']));

    return $admin;
}

function contractRecord(User $user, Company $company): Contract
{
    return Contract::create(['type' => 'service', 'final_price' => 1250, 'status' => 'draft', 'user_id' => $user->id, 'company_id' => $company->id]);
}

it('shows contracts as cards to administrators', function () {
    $admin = contractAdmin();
    $employee = User::factory()->create(['name' => 'Sales Employee']);
    $company = Company::create(['user_id' => $admin->id, 'name' => 'Acme Company', 'location' => 'Amman', 'phone' => '0790000001']);
    $contract = contractRecord($employee, $company);
    $this->actingAs($admin)->get(route('contracts.index'))->assertOk()->assertSee('Contracts Management')->assertSee('Acme Company')->assertSee('Sales Employee')->assertSee('1,250.00')->assertSee(route('contracts.show', $contract->id));
});

it('shows contract details with edit and delete actions', function () {
    $admin = contractAdmin();
    $employee = User::factory()->create(['name' => 'Assigned Employee']);
    $company = Company::create(['user_id' => $admin->id, 'name' => 'Details Company', 'location' => 'Aqaba', 'phone' => '0790000007']);
    $contract = contractRecord($employee, $company);
    $this->actingAs($admin)->get(route('contracts.show', $contract->id))->assertOk()->assertSee('Details Company')->assertSee('Assigned Employee')->assertSee('Edit Contract')->assertSee('Delete Contract')->assertSee('value="DELETE"', false);
});

it('protects contract management routes', function () {
    $this->get(route('contracts.index'))->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create())->get(route('contracts.index'))->assertForbidden();
});

it('creates, updates, and deletes a contract', function () {
    $admin = contractAdmin();
    $employee = User::factory()->create();
    $company = Company::create(['user_id' => $admin->id, 'name' => 'Managed Company', 'location' => 'Amman', 'phone' => '0790000008']);
    $this->actingAs($admin)->post(route('contracts.store'), ['type' => 'tech', 'final_price' => 900, 'status' => 'pending', 'user_id' => $employee->id, 'company_id' => $company->id])->assertRedirect(route('contracts.index'))->assertSessionHas('success');
    $contract = Contract::firstOrFail();
    $this->assertDatabaseHas('contracts', ['id' => $contract->id, 'type' => 'tech', 'final_price' => 900, 'status' => 'pending']);
    $this->actingAs($admin)->put(route('contracts.update', $contract->id), ['type' => 'service', 'final_price' => 1100, 'status' => 'completed', 'user_id' => $employee->id, 'company_id' => $company->id])->assertRedirect(route('contracts.index'));
    $this->assertDatabaseHas('contracts', ['id' => $contract->id, 'status' => 'completed', 'final_price' => 1100]);
    $this->actingAs($admin)->delete(route('contracts.destroy', $contract->id))->assertRedirect(route('contracts.index'))->assertSessionHas('success');
    $this->assertModelMissing($contract);
});

it('shows status dropdown options on contract create and edit forms', function () {
    $admin = contractAdmin();
    $employee = User::factory()->create();
    $company = Company::create(['user_id' => $admin->id, 'name' => 'Dropdown Company', 'location' => 'Amman', 'phone' => '0790000009']);
    $contract = contractRecord($employee, $company);

    $this->actingAs($admin)->get(route('contracts.create'))
        ->assertOk()
        ->assertSee('<select id="status" name="status"', false)
        ->assertSee('value="pending"', false)
        ->assertSee('value="completed"', false)
        ->assertSee('value="cancelled"', false);

    $this->actingAs($admin)->get(route('contracts.edit', $contract->id))
        ->assertOk()
        ->assertSee('<select id="status" name="status"', false)
        ->assertSee('value="pending"', false)
        ->assertSee('value="completed"', false)
        ->assertSee('value="cancelled"', false);
});

it('rejects invalid contract data', function () {
    $admin = contractAdmin();
    $this->actingAs($admin)->from(route('contracts.create'))->post(route('contracts.store'), ['type' => 'invalid', 'final_price' => -1, 'status' => 'invalid', 'user_id' => 999, 'company_id' => 999])->assertRedirect(route('contracts.create'))->assertSessionHasErrors(['type', 'final_price', 'status', 'user_id', 'company_id']);
    $this->assertDatabaseCount('contracts', 0);
});
