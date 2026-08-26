<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;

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

});

// Logout
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');