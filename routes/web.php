<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\ContractController;
use App\Http\Controllers\DashbaordController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SalesViewController;
use App\Http\Controllers\ServiceCatalogController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\TechServiceController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect('/login');
});

Route::get('/login', [AuthController::class, 'index'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware(['auth', 'admin'])->group(function () {
    // Route::resource('company', CompanyController::class)->parameters(['company' => 'id']);
    Route::get('company', [CompanyController::class, 'index'])->name('company.index');
    Route::get('company/create', [CompanyController::class, 'create'])->name('company.create');
    Route::get('company/{id}', [CompanyController::class, 'show'])->name('company.show');
    Route::post('company/store', [CompanyController::class, 'store'])->name('company.store');
    Route::get('company/edit/{id}', [CompanyController::class, 'edit'])->name('company.edit');
    Route::put('company/update/{id}', [CompanyController::class, 'update'])->name('company.update');
    Route::delete('company/destroy/{id}', [CompanyController::class, 'destroy'])->name('company.destroy');

    Route::resource('roles', RoleController::class)->parameters(['roles' => 'id'])->except(['show']);
    Route::get('/dashboard', [DashbaordController::class, 'index'])->name('dashboard');
    Route::get('user', [UserController::class, 'index'])->name('user.index');
    Route::get('user/create', [UserController::class, 'create'])->name('user.create');
    Route::get('user/edit/{id}', [UserController::class, 'edit'])->name('user.edit');
    Route::get('user/{id}', [UserController::class, 'show'])->name('user.show');
    Route::post('user', [UserController::class, 'store'])->name('user.store');
    Route::put('user/{id}', [UserController::class, 'update'])->name('user.update');
    Route::delete('user/{id}', [UserController::class, 'destroy'])->name('user.destroy');

    Route::resource('contracts', ContractController::class)->parameters(['contracts' => 'id']);
    Route::get('service-catalog', [ServiceCatalogController::class, 'index'])->name('service-catalog.index');
    Route::resource('services', ServiceController::class)->parameters(['services' => 'id'])->except(['show']);
    Route::resource('tech-services', TechServiceController::class)->parameters(['tech-services' => 'id'])->except(['show']);
});

Route::middleware(['auth', 'role:admin|employee'])->group(function () {
    Route::get('sales-view', [SalesViewController::class, 'create'])->name('sales-view.create');
    Route::post('sales-view', [SalesViewController::class, 'store'])->name('sales-view.store');
    Route::post('sales-view/contracts/{id}/retry', [SalesViewController::class, 'retryCustomerCare'])->whereNumber('id')->name('sales-view.retry');
    Route::get('sales-view/items', [SalesViewController::class, 'items'])->name('sales-view.items');
});
