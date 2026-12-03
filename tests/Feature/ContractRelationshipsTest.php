<?php

use App\Models\Company;
use App\Models\Contract;
use App\Models\Service;
use App\Models\TechService;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('links contracts to their company, sales employee, notes, and polymorphic items', function (string $itemModel, string $contractType) {
    $salesEmployee = User::factory()->create();
    $company = Company::query()->create([
        'user_id' => $salesEmployee->id,
        'name' => 'Acme Company',
        'location' => 'Amman',
        'phone' => '0790000001',
    ]);
    $company->users()->attach($salesEmployee);
    $contract = Contract::query()->create([
        'type' => $contractType,
        'final_price' => 250,
        'status' => 'draft',
        'user_id' => $salesEmployee->id,
        'company_id' => $company->id,
    ]);
    $item = $itemModel::query()->create([
        'name' => 'Contract item',
        'description' => 'Current sales item',
        'price' => 125,
    ]);
    $contractDetail = $item->contractDetails()->create([
        'contract_id' => $contract->id,
        'description' => 'Agreed contract item',
        'quantity' => 2,
        'price' => 125,
    ]);
    $contractNote = $contract->contractNotes()->create([
        'note' => 'Customer approved the contract.',
    ]);

    expect($salesEmployee->companies()->whereKey($company->id)->exists())->toBeTrue()
        ->and($salesEmployee->contracts()->whereKey($contract->id)->exists())->toBeTrue()
        ->and($company->contracts()->whereKey($contract->id)->exists())->toBeTrue()
        ->and($contract->user->is($salesEmployee))->toBeTrue()
        ->and($contract->company->is($company))->toBeTrue()
        ->and($contractDetail->contract->is($contract))->toBeTrue()
        ->and($contractDetail->item->is($item))->toBeTrue()
        ->and($contractNote->contract->is($contract))->toBeTrue();
})->with([
    'service item' => [Service::class, 'service'],
    'tech service item' => [TechService::class, 'tech'],
]);
