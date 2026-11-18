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
    ->middleware(\App\Http\Middleware\LoginAttempts::class)->name('login.submit');

// Preserve old bookmarks and submissions while presenting a single sign-in page.
Route::get('/login/admin', fn () => redirect()->route('login'))->name('login.admin');
Route::post('/login/admin', [AuthController::class, 'login'])
    ->middleware(\App\Http\Middleware\LoginAttempts::class)->name('login.admin.submit');

Route::middleware('auth')->group(function () {
    Route::post('/session/activity', fn () => response()->noContent())->name('session.activity');
    Route::post('/notifications/read', function (\Illuminate\Http\Request $request) {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);
        if ($request->user()->isAdmin()) {
            $latestActivityId = \App\Models\ProductActivity::max('id');
            if ($latestActivityId) {
                $request->user()->forceFill(['product_activity_last_seen_id' => $latestActivityId])->save();
            }
        }
        return $request->expectsJson() ? response()->noContent() : back();
    })->name('notifications.read');

    Route::get('/change-password', [AuthController::class, 'showChangePassword'])->name('password.change');
    Route::post('/change-password', [AuthController::class, 'changePassword'])->middleware('throttle:6,1,password-change:')->name('password.change.store');
});

Route::middleware('guest')->group(function () {
    Route::get('/forgot-password', [\App\Http\Controllers\PasswordRecoveryController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [\App\Http\Controllers\PasswordRecoveryController::class, 'store'])->middleware('throttle:5,1,password-recovery:')->name('password.request.store');
});
Route::middleware(['auth','password.changed','admin'])->group(function () {
    Route::get('/admin/password-recovery', [\App\Http\Controllers\PasswordRecoveryController::class, 'index'])->name('admin.password-recovery.index');
    Route::post('/admin/password-recovery/{recovery}', [\App\Http\Controllers\PasswordRecoveryController::class, 'review'])->middleware('throttle:6,1,recovery-review:')->name('admin.password-recovery.review');
});

// Authenticated routes
Route::middleware(['auth', 'password.changed'])->group(function () {

    // Dashboard
    Route::post('/admin/settings/verify-email', [\App\Http\Controllers\AdminSettingsController::class, 'verifyEmail'])
        ->middleware(['admin', 'throttle:30,1,settings-email:'])->name('admin.settings.verify-email');
    Route::post('/admin/settings/verify-password', [\App\Http\Controllers\AdminSettingsController::class, 'verifyPassword'])
        ->middleware(['admin', 'throttle:10,1,settings-password:'])->name('admin.settings.verify-password');
    Route::get('/admin/settings', [\App\Http\Controllers\AdminSettingsController::class, 'edit'])->middleware('admin')->name('admin.settings');
    Route::put('/admin/settings', [\App\Http\Controllers\AdminSettingsController::class, 'update'])
        ->middleware(['admin', 'throttle:6,1,admin-settings:'])->name('admin.settings.update');
    Route::prefix('super-admin/settings')->name('super-admin.settings')->group(function () {
        Route::post('/verify-email', [\App\Http\Controllers\SuperAdminSettingsController::class, 'verifyEmail'])
            ->middleware('throttle:30,1,settings-email:')->name('.verify-email');
        Route::post('/verify-password', [\App\Http\Controllers\SuperAdminSettingsController::class, 'verifyPassword'])
            ->middleware('throttle:10,1,settings-password:')->name('.verify-password');
        Route::get('/forgot-pin', [\App\Http\Controllers\SuperAdminSettingsController::class, 'forgotPin'])->name('.pin.forgot');
        Route::post('/reset-pin', [\App\Http\Controllers\SuperAdminSettingsController::class, 'resetPin'])->middleware('throttle:5,5,pin-reset:')->name('.pin.reset');
        Route::put('/pin', [\App\Http\Controllers\SuperAdminSettingsController::class, 'changePin'])->middleware('throttle:5,5,pin-change:')->name('.pin');
        Route::get('/', [\App\Http\Controllers\SuperAdminSettingsController::class, 'gate']);
        Route::post('/unlock', [\App\Http\Controllers\SuperAdminSettingsController::class, 'unlock'])->name('.unlock');
        Route::post('/lock', [\App\Http\Controllers\SuperAdminSettingsController::class, 'lock'])->name('.lock');
        Route::get('/edit', [\App\Http\Controllers\SuperAdminSettingsController::class, 'edit'])->name('.edit');
        Route::put('/', [\App\Http\Controllers\SuperAdminSettingsController::class, 'update'])->name('.update');
    });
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
    Route::get('/raw-materials/restock/options', [\App\Http\Controllers\BulkRestockController::class, 'options'])->name('raw-materials.restock.options');
    Route::post('/raw-materials/restock', [\App\Http\Controllers\BulkRestockController::class, 'store'])->name('raw-materials.restock');
    Route::get('/raw-materials/options', [RawMaterialController::class, 'options'])->name('raw-materials.options');
    Route::put('/raw-materials/valuation', [RawMaterialController::class, 'updateValuation'])
        ->middleware('admin')->name('raw-materials.valuation.update');
    Route::resource('raw-materials', RawMaterialController::class)->only(['index', 'create', 'store', 'edit', 'update']);
    Route::get('/raw-materials/{raw_material}/stock', [RawMaterialController::class, 'stockDetails'])->name('raw-materials.stock.details');
    Route::post('/raw-materials/{raw_material}/stock', [RawMaterialController::class, 'stock'])->name('raw-materials.stock');
    Route::get('/raw-materials/{raw_material}/history', [RawMaterialController::class, 'history'])->name('raw-materials.history');

    Route::get('/purchase-orders/{purchase_order}/print', [\App\Http\Controllers\PurchaseOrderController::class, 'print'])->name('purchase-orders.print');
    Route::patch('/purchase-orders/{purchase_order}/status', [\App\Http\Controllers\PurchaseOrderController::class, 'status'])->name('purchase-orders.status');
    Route::post('/purchase-orders/{purchase_order}/receive', [\App\Http\Controllers\PurchaseOrderController::class, 'receive'])->name('purchase-orders.receive');
    Route::post('/purchase-orders/{purchase_order}/complete', [\App\Http\Controllers\PurchaseOrderController::class, 'complete'])->name('purchase-orders.complete');
    Route::resource('purchase-orders', \App\Http\Controllers\PurchaseOrderController::class)->except('destroy');

    // Sales
    Route::get('/sales/products', [SalesController::class, 'products'])->name('sales.products');
    Route::put('/sales/photocopy-prices', [SalesController::class, 'configurePhotocopy'])
        ->middleware('admin')->name('sales.photocopy-prices.update');
    Route::put('/sales/tarpaulin-sizes', [SalesController::class, 'configureTarpaulin'])
        ->middleware('admin')->name('sales.tarpaulin-sizes.update');
    Route::put('/sales/photo-printing-sizes', [SalesController::class, 'configurePhotoPrinting'])
        ->middleware('admin')->name('sales.photo-printing-sizes.update');
    Route::put('/sales/rush-id-sets', [SalesController::class, 'configureRushId'])
        ->middleware('admin')->name('sales.rush-id-sets.update');
    Route::get('/sales', [SalesController::class, 'index'])
        ->name('sales.index');
    Route::post('/sales/checkout', [SalesController::class, 'checkout'])
        ->block(120, 10)->name('sales.checkout');
    Route::get('/sales/payment', [SalesController::class, 'payment'])
        ->block(120, 10)->name('sales.payment');
    Route::post('/sales/payment', [SalesController::class, 'completePayment'])
        ->block(120, 10)->name('sales.complete');

    // Reports
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/print', [ReportController::class, 'index'])->name('reports.print');

    // Products
    Route::put('/products/markup', [ProductController::class, 'updateMarkup'])
        ->middleware('admin')->name('products.markup.update');
    Route::get('/products/{product}/image', [ProductController::class, 'image'])->name('products.image');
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

    Route::middleware('admin')->prefix('admin/manage')->name('admin.manage.')->group(function () {
        Route::get('/', [\App\Http\Controllers\ShopManagementController::class, 'index'])->name('index');
        Route::get('/settings', [\App\Http\Controllers\ShopManagementController::class, 'settings'])->name('settings');
        Route::put('/settings', [\App\Http\Controllers\ShopManagementController::class, 'updateSettings'])->name('settings.update');
        Route::get('/access', [\App\Http\Controllers\ShopManagementController::class, 'access'])->name('access');
        Route::patch('/access/{user}', [\App\Http\Controllers\ShopManagementController::class, 'updateAccess'])->name('access.update');
        Route::get('/password', [\App\Http\Controllers\ShopManagementController::class, 'password'])->name('password');
        Route::put('/password', [\App\Http\Controllers\ShopManagementController::class, 'updatePassword'])->name('password.update');
        Route::get('/backups', [\App\Http\Controllers\ShopBackupController::class, 'index'])->name('backups');
        Route::post('/backups/download', [\App\Http\Controllers\ShopBackupController::class, 'download'])->name('backups.download');
        Route::get('/backups/review', [\App\Http\Controllers\ShopBackupController::class, 'showReview'])->name('backups.review.show');
        Route::post('/backups/review', [\App\Http\Controllers\ShopBackupController::class, 'review'])->block(120, 10)->name('backups.review');
        Route::post('/backups/restore', [\App\Http\Controllers\ShopBackupController::class, 'restore'])->block(120, 10)->name('backups.restore');
        Route::get('/backups/safety/{token}', [\App\Http\Controllers\ShopBackupController::class, 'safety'])->name('backups.safety');
        Route::get('/backups/weekly/{filename}', [\App\Http\Controllers\ShopBackupController::class, 'weekly'])->name('backups.weekly');
    });

    Route::get('/admin/backlogs', [\App\Http\Controllers\BacklogController::class, 'index'])->middleware('admin')->name('admin.backlogs.index');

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
