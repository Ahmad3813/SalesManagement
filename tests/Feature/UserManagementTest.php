<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

it('automatically assigns a unique uuid to every user', function () {
    $firstUser = User::factory()->create();
    $secondUser = User::factory()->create();

    expect(Str::isUuid($firstUser->uuid))->toBeTrue()
        ->and(Str::isUuid($secondUser->uuid))->toBeTrue()
        ->and($secondUser->uuid)->not->toBe($firstUser->uuid);
});

it('shows country selection on the create user form', function () {
    $admin = User::factory()->create();
    $admin->assignRole(Role::create(['name' => 'admin']));

    $response = $this->actingAs($admin)->get(route('user.create'));

    $response
        ->assertOk()
        ->assertSee('United Kingdom (+44)')
        ->assertSee('United States (+1)')
        ->assertSee('name="phone_country"', false)
        ->assertSee('inputmode="numeric"', false)
        ->assertSee('data-password-toggle', false)
        ->assertSee('data-target="password_confirmation"', false);
});

it('stores a user phone in international format for the selected country', function () {
    $admin = User::factory()->create();
    $admin->assignRole(Role::create(['name' => 'admin']));
    Role::create(['name' => 'sales']);

    $response = $this->actingAs($admin)->post(route('user.store'), [
        'name' => 'London User',
        'email' => 'london@example.com',
        'phone_country' => 'GB',
        'phone' => '02079460018',
        'role' => 'sales',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ]);

    $response
        ->assertRedirect(route('user.index'))
        ->assertSessionHasNoErrors();
    $user = User::where('email', 'london@example.com')->firstOrFail();
    expect($user->phone)->toBe('442079460018');
    expect(Hash::check('Password123!', $user->password))->toBeTrue();
    expect($user->hasRole('sales'))->toBeTrue();
});

it('rejects a user phone that is invalid for the selected country', function () {
    $admin = User::factory()->create();
    $admin->assignRole(Role::create(['name' => 'admin']));
    Role::create(['name' => 'sales']);

    $response = $this->actingAs($admin)->post(route('user.store'), [
        'name' => 'Invalid Phone User',
        'email' => 'invalid-phone@example.com',
        'phone_country' => 'JO',
        'phone' => '1234',
        'role' => 'sales',
        'password' => 'Password123!',
        'password_confirmation' => 'Password123!',
    ]);

    $response->assertSessionHasErrors([
        'phone' => 'The user phone number is not valid for the selected country.',
    ]);
    $this->assertDatabaseMissing('users', ['email' => 'invalid-phone@example.com']);
});
