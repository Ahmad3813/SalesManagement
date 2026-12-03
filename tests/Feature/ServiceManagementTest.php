<?php

use App\Models\Company;
use App\Models\Contract;
use App\Models\Service;
use App\Models\TechService;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

it('shows both service category cards to an administrator', function () {
    $adminRole = Role::create(['name' => 'admin']);
    $admin = User::factory()->create();
    $admin->assignRole($adminRole);
    Service::create(['name' => 'Installation', 'price' => 100]);
    TechService::create(['name' => 'Website', 'price' => 500]);

    $response = $this->actingAs($admin)->get(route('service-catalog.index'));

    $response
        ->assertOk()
        ->assertSee('Services Management')
        ->assertSee('Services')
        ->assertSee('Tech Services')
        ->assertSee('1 service')
        ->assertSee('1 tech service');
});

it('redirects guests away from service management', function () {
    $response = $this->get(route('service-catalog.index'));

    $response->assertRedirect(route('login'));
});

it('forbids non-administrators from service management', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('service-catalog.index'));

    $response->assertForbidden();
});

it('renders the catalog item list', function (string $routePrefix, string $modelClass, string $itemName) {
    $adminRole = Role::create(['name' => 'admin']);
    $admin = User::factory()->create();
    $admin->assignRole($adminRole);
    $modelClass::create(['name' => $itemName, 'price' => 50]);

    $response = $this->actingAs($admin)->get(route($routePrefix.'.index'));

    $response
        ->assertOk()
        ->assertSee($itemName)
        ->assertSee('50.00');
})->with([
    'service' => ['services', Service::class, 'Installation'],
    'tech service' => ['tech-services', TechService::class, 'Website Development'],
]);

it('renders the catalog item creation form', function (string $routePrefix, string $heading) {
    $adminRole = Role::create(['name' => 'admin']);
    $admin = User::factory()->create();
    $admin->assignRole($adminRole);

    $response = $this->actingAs($admin)->get(route($routePrefix.'.create'));

    $response
        ->assertOk()
        ->assertSee($heading)
        ->assertSee('name="price"', false);
})->with([
    'service' => ['services', 'Create Service'],
    'tech service' => ['tech-services', 'Create Tech Service'],
]);

it('creates a catalog item with valid data', function (string $routePrefix, string $table) {
    $adminRole = Role::create(['name' => 'admin']);
    $admin = User::factory()->create();
    $admin->assignRole($adminRole);

    $response = $this->actingAs($admin)->post(route($routePrefix.'.store'), [
        'name' => 'Managed service',
        'description' => 'Created through the management page.',
        'price' => '125.50',
    ]);

    $response
        ->assertRedirect(route($routePrefix.'.index'))
        ->assertSessionHas('success');
    $this->assertDatabaseHas($table, [
        'name' => 'Managed service',
        'price' => 125.50,
    ]);
})->with([
    'service' => ['services', 'services'],
    'tech service' => ['tech-services', 'tech_services'],
]);

it('rejects invalid catalog item data', function (string $routePrefix, string $table) {
    $adminRole = Role::create(['name' => 'admin']);
    $admin = User::factory()->create();
    $admin->assignRole($adminRole);

    $response = $this
        ->actingAs($admin)
        ->from(route($routePrefix.'.create'))
        ->post(route($routePrefix.'.store'), [
            'name' => '',
            'price' => -1,
        ]);

    $response
        ->assertRedirect(route($routePrefix.'.create'))
        ->assertSessionHasErrors(['name', 'price']);
    $this->assertDatabaseCount($table, 0);
})->with([
    'service' => ['services', 'services'],
    'tech service' => ['tech-services', 'tech_services'],
]);

it('updates a catalog item', function (string $routePrefix, string $modelClass, string $table) {
    $adminRole = Role::create(['name' => 'admin']);
    $admin = User::factory()->create();
    $admin->assignRole($adminRole);
    $item = $modelClass::create(['name' => 'Old name', 'price' => 50]);

    $response = $this->actingAs($admin)->put(route($routePrefix.'.update', $item->id), [
        'name' => 'Updated name',
        'description' => 'Updated description.',
        'price' => '75.25',
    ]);

    $response
        ->assertRedirect(route($routePrefix.'.index'))
        ->assertSessionHas('success');
    $this->assertDatabaseHas($table, [
        'id' => $item->id,
        'name' => 'Updated name',
        'price' => 75.25,
    ]);
})->with([
    'service' => ['services', Service::class, 'services'],
    'tech service' => ['tech-services', TechService::class, 'tech_services'],
]);

it('deletes an unused catalog item', function (string $routePrefix, string $modelClass, string $table) {
    $adminRole = Role::create(['name' => 'admin']);
    $admin = User::factory()->create();
    $admin->assignRole($adminRole);
    $item = $modelClass::create(['name' => 'Unused service', 'price' => 50]);

    $response = $this->actingAs($admin)->delete(route($routePrefix.'.destroy', $item->id));

    $response
        ->assertRedirect(route($routePrefix.'.index'))
        ->assertSessionHas('success');
    $this->assertDatabaseMissing($table, ['id' => $item->id]);
})->with([
    'service' => ['services', Service::class, 'services'],
    'tech service' => ['tech-services', TechService::class, 'tech_services'],
]);

it('keeps a catalog item that is already used in a contract', function (string $routePrefix, string $modelClass, string $contractType) {
    $adminRole = Role::create(['name' => 'admin']);
    $admin = User::factory()->create();
    $admin->assignRole($adminRole);
    $company = Company::create([
        'user_id' => $admin->id,
        'name' => 'Acme Company',
        'location' => 'Amman',
        'phone' => '0790000001',
    ]);
    $contract = Contract::create([
        'type' => $contractType,
        'final_price' => 50,
        'status' => 'draft',
        'user_id' => $admin->id,
        'company_id' => $company->id,
    ]);
    $item = $modelClass::create(['name' => 'Contract item', 'price' => 50]);
    $item->contractDetails()->create([
        'contract_id' => $contract->id,
        'quantity' => 1,
        'price' => 50,
    ]);

    $response = $this->actingAs($admin)->delete(route($routePrefix.'.destroy', $item->id));

    $response
        ->assertRedirect(route($routePrefix.'.index'))
        ->assertSessionHas('error');
    $this->assertModelExists($item);
})->with([
    'service' => ['services', Service::class, 'service'],
    'tech service' => ['tech-services', TechService::class, 'tech'],
]);
