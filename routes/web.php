<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\AccountController;

// Main URL
Route::get('/', function () {
    return redirect()->route('login');
});

// Login
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.submit');

// Authenticated routes
Route::middleware('auth')->group(function () {

    // Admin Dashboard
    Route::get('/admin/dashboard', function () {
        if (auth()->user()->role !== 'admin') {
            abort(403, 'Unauthorized access.');
        }

        return view('admin.dashboard');
    })->name('admin.dashboard');

    // Employee Dashboard
    Route::get('/employee/dashboard', function () {
        if (auth()->user()->role !== 'employee') {
            abort(403, 'Unauthorized access.');
        }

        return view('employee.dashboard');
    })->name('employee.dashboard');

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