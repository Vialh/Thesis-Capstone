<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\StockMovementController;
use App\Http\Controllers\RawMaterialController;
use App\Http\Controllers\SalesController;
use App\Http\Controllers\ReportController;

// Main URL
Route::get('/', function () {
    return redirect()->route(auth()->check() ? 'admin.dashboard' : 'login');
});

// Login
Route::get('/login', [AuthController::class, 'showLogin'])
    ->name('login');

Route::post('/login', [AuthController::class, 'login'])
    ->name('login.submit');

Route::middleware('auth')->group(function () {
    Route::get('/change-password', [AuthController::class, 'showChangePassword'])->name('password.change');
    Route::post('/change-password', [AuthController::class, 'changePassword'])->middleware('throttle:6,1')->name('password.change.store');
});

// Authenticated routes
Route::middleware(['auth', 'password.changed'])->group(function () {

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'admin'])
        ->name('admin.dashboard');

    // Admin Dashboard
    Route::get('/admin/dashboard', [DashboardController::class, 'admin'])
        ->name('admin.dashboard.legacy');

    Route::post('/admin/product-activities/read', [DashboardController::class, 'markProductActivitiesRead'])
        ->name('admin.product-activities.read');
    Route::get('/admin/product-activities/{activity}', [DashboardController::class, 'openProductActivity'])
        ->middleware('admin')->name('admin.product-activities.open');

    // Employee Dashboard
    Route::get('/employee/dashboard', [DashboardController::class, 'employee'])
        ->name('employee.dashboard');

    // Raw materials
    Route::resource('raw-materials', RawMaterialController::class)->only(['index', 'create', 'store', 'edit', 'update']);
    Route::post('/raw-materials/{raw_material}/stock', [RawMaterialController::class, 'stock'])->name('raw-materials.stock');
    Route::get('/raw-materials/{raw_material}/history', [RawMaterialController::class, 'history'])->name('raw-materials.history');

    // Sales
    Route::get('/sales', [SalesController::class, 'index'])
        ->name('sales.index');
    Route::post('/sales/checkout', [SalesController::class, 'checkout'])
        ->name('sales.checkout');
    Route::get('/sales/payment', [SalesController::class, 'payment'])
        ->name('sales.payment');
    Route::post('/sales/payment', [SalesController::class, 'completePayment'])
        ->name('sales.complete');

    // Reports
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/print', [ReportController::class, 'index'])->name('reports.print');

    // Products
    Route::get('/products/archived', [ProductController::class, 'archived'])
        ->name('products.archived');
    Route::patch('/products/{product}/archive', [ProductController::class, 'archive'])
        ->name('products.archive');
    Route::patch('/products/{product}/restore', [ProductController::class, 'restore'])
        ->name('products.restore');
    Route::resource('products', ProductController::class)->except(['destroy']);

    // Categories
    Route::resource('categories', CategoryController::class);


    // =========================
    // STOCK
    // =========================

    // Stock Movement History
    Route::get('/stock', [StockMovementController::class, 'index'])
        ->name('stock.index');

    // Stock In
    Route::get('/stock/in', [StockMovementController::class, 'createIn'])
        ->name('stock.in');

    Route::post('/stock/in', [StockMovementController::class, 'storeIn'])
        ->name('stock.in.store');

    // Stock Out
    Route::get('/stock/out', [StockMovementController::class, 'createOut'])
        ->name('stock.out');

    Route::post('/stock/out', [StockMovementController::class, 'storeOut'])
        ->name('stock.out.store');


    // =========================
    // ADMIN ACCOUNTS
    // =========================

    Route::middleware('admin')
        ->prefix('admin/accounts')
        ->name('admin.accounts.')
        ->group(function () {

            Route::get('/', [AccountController::class, 'index'])
                ->name('index');

            Route::get('/archived', [AccountController::class, 'archived'])
                ->name('archived');

            Route::get('/create', [AccountController::class, 'create'])
                ->name('create');

            Route::post('/', [AccountController::class, 'store'])
                ->name('store');

            Route::get('/{user}/edit', [AccountController::class, 'edit'])
                ->name('edit');

            Route::put('/{user}', [AccountController::class, 'update'])
                ->name('update');

            Route::patch('/{user}/archive', [AccountController::class, 'archive'])
                ->name('archive');

            Route::patch('/{user}/restore', [AccountController::class, 'restore'])
                ->name('restore');
        });
});

// Logout
Route::post('/logout', [AuthController::class, 'logout'])
    ->name('logout');
