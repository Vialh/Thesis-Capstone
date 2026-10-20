<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\StockMovementController;
use App\Http\Controllers\ReportController;

// Main URL
Route::get('/', function () {
    return view('welcome');
});

// Login
Route::get('/login', [AuthController::class, 'showLogin'])
    ->name('login');

Route::post('/login', [AuthController::class, 'login'])
    ->name('login.submit');

// Authenticated routes
Route::middleware('auth')->group(function () {

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'admin'])
        ->name('admin.dashboard');

    // Admin Dashboard
    Route::get('/admin/dashboard', [DashboardController::class, 'admin'])
        ->name('admin.dashboard.legacy');

    Route::post('/admin/product-activities/read', [DashboardController::class, 'markProductActivitiesRead'])
        ->name('admin.product-activities.read');

    // Employee Dashboard
    Route::get('/employee/dashboard', [DashboardController::class, 'employee'])
        ->name('employee.dashboard');

    // Reports
Route::get('/reports', [ReportController::class, 'index'])
    ->name('reports.index');

    // Sales
    Route::get('/sales', function () {
        return view('sales.index');
    })->name('sales.index');

    // Products
    Route::resource('products', ProductController::class);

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