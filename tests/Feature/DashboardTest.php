<?php

use App\Models\Company;
use App\Models\Contract;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

it('shows the current user company and contract totals to an administrator', function () {
    $adminRole = Role::create(['name' => 'admin']);
    $admin = User::factory()->create();
    $admin->assignRole($adminRole);
    $employee = User::factory()->create();
    $firstCompany = Company::create(['name' => 'First Company', 'user_id' => $admin->id, 'location' => 'Amman', 'phone' => '0790000001']);
    Company::create(['name' => 'Second Company', 'user_id' => $admin->id, 'location' => 'Aqaba', 'phone' => '0790000002']);
    Contract::create(['type' => 'service', 'final_price' => 100, 'status' => 'draft', 'user_id' => $employee->id, 'company_id' => $firstCompany->id]);
    Contract::create(['type' => 'tech', 'final_price' => 200, 'status' => 'draft', 'user_id' => $employee->id, 'company_id' => $firstCompany->id]);

    $response = $this
        ->actingAs($admin)
        ->get(route('dashboard'));

    $response
        ->assertOk()
        ->assertViewHas('totalUsers', 2)
        ->assertViewHas('totalCompanies', 2)
        ->assertViewHas('totalContracts', 2)
        ->assertSee('Total Users')
        ->assertSee('registered users')
        ->assertSee('Total Companies')
        ->assertSee('registered companies')
        ->assertSee('Total Contracts')
        ->assertSee('created contracts');
});
