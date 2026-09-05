<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\DashboardController;

// Main URL
Route::get('/', function () {
    return view('welcome');
});

// Login
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.submit');

// Authenticated routes
Route::middleware('auth')->group(function () {

    // Dashboard (for both Admin and Employee)
    Route::get('/dashboard', [DashboardController::class, 'admin'])->name('admin.dashboard');

    // Admin Dashboard (legacy route)
    Route::get('/admin/dashboard', [DashboardController::class, 'admin'])->name('admin.dashboard.legacy');

    // Employee Dashboard (legacy route)
    Route::get('/employee/dashboard', [DashboardController::class, 'employee'])->name('employee.dashboard');

    // UI screens
    Route::get('/products', function () {
        return view('products.index');
    })->name('products.index');

    Route::get('/reports', function () {
        return view('reports.index');
    })->name('reports.index');

    Route::get('/sales', function () {
        return view('sales.index');
    })->name('sales.index');

    // Categories
    Route::resource('categories', CategoryController::class);

    Route::middleware('admin')->prefix('admin/accounts')->name('admin.accounts.')->group(function () {
        Route::get('/', [AccountController::class, 'index'])->name('index');
        Route::get('/archived', [AccountController::class, 'archived'])->name('archived');
        Route::get('/create', [AccountController::class, 'create'])->name('create');
        Route::post('/', [AccountController::class, 'store'])->name('store');
        Route::get('/{user}/edit', [AccountController::class, 'edit'])->name('edit');
        Route::put('/{user}', [AccountController::class, 'update'])->name('update');
        Route::patch('/{user}/archive', [AccountController::class, 'archive'])->name('archive');
        Route::patch('/{user}/restore', [AccountController::class, 'restore'])->name('restore');
    });

});

// Logout
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');