<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

it('authenticates a user through the registered login post route', function () {
    $user = User::factory()->create([
        'email' => 'sales@example.com',
        'password' => 'password',
    ]);
    $user->assignRole(Role::create(['name' => 'admin']));

    $response = $this->post(route('login.post'), [
        'email' => 'sales@example.com',
        'password' => 'password',
    ]);

    $response
        ->assertRedirect(route('dashboard'))
        ->assertSessionHasNoErrors();
    $this->assertAuthenticatedAs($user);
});

it('redirects an employee to the sales view after login', function () {
    $employee = User::factory()->create([
        'email' => 'employee@example.com',
        'password' => 'password',
    ]);
    $employee->assignRole(Role::create(['name' => 'employee']));

    $response = $this->post(route('login.post'), [
        'email' => 'employee@example.com',
        'password' => 'password',
    ]);

    $response
        ->assertRedirect(route('sales-view.create'))
        ->assertSessionHasNoErrors();
    $this->assertAuthenticatedAs($employee);
});
