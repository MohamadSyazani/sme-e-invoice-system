<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FailedLoginController;
use App\Http\Controllers\InventoryReportController;
use App\Http\Controllers\LoginLogController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductScanController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\CustomerController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('dashboard'));

/*
|--------------------------------------------------------------------------
| Module 1 — Authentication (guests only)
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    // Brute-force lockout (5 failed attempts -> 1 minute) is handled inside LoginController,
    // so the login page can show a countdown instead of a raw 429 error page.
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

/*
|--------------------------------------------------------------------------
| Logged-in area (ACTIVE accounts only)
|--------------------------------------------------------------------------
| Other modules: add your routes inside this group, and wrap Owner-only
| screens in ->middleware('role:OWNER'). Cashier-allowed screens use
| ->middleware('role:OWNER,CASHIER') or simply no role middleware.
*/
Route::middleware(['auth', 'active', 'password.changed'])->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    // Module 1 — My Profile (every role; also the only page open while a password change is pending)
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    // Module 1 — Owner only
    Route::middleware('role:OWNER')->group(function () {
        Route::resource('staff', StaffController::class)
            ->parameters(['staff' => 'user'])
            ->except('show');
        Route::patch('staff/{user}/status', [StaffController::class, 'toggleStatus'])
            ->name('staff.toggle-status');

        Route::get('reports/login-logs', [LoginLogController::class, 'index'])
            ->name('reports.login-logs');
        Route::get('reports/login-logs/export', [LoginLogController::class, 'export'])
            ->name('reports.login-logs.export');
        Route::get('reports/failed-logins', [FailedLoginController::class, 'index'])
            ->name('reports.failed-logins');
    });

    // Module 2 — Hardware Product & Inventory Management
    // Owner only: add, edit, restock, archive, delete, AI photo scan, and the inventory report.
    Route::middleware('role:OWNER')->group(function () {
        Route::get('products/report', InventoryReportController::class)->name('products.report');
        // AI Photo Scanner. Limited to 10 scans a minute per user to protect the Gemini quota.
        Route::post('products/scan', ProductScanController::class)
            ->middleware('throttle:10,1')
            ->name('products.scan');
        Route::resource('products', ProductController::class)->except(['index', 'show']);
        Route::patch('products/{product}/stock', [ProductController::class, 'addStock'])
            ->name('products.add-stock');
        Route::patch('products/{product}/status', [ProductController::class, 'toggleStatus'])
            ->name('products.toggle-status');
    });
    // Owner and Cashier: the catalog. Cashiers get a read-only view without cost prices.
    Route::get('products', [ProductController::class, 'index'])->name('products.index');
});
Route::middleware(['auth'])->group(function () {
    // Owner and Cashier: view active customers and customer details.
    Route::get('/customers', [CustomerController::class, 'index'])
        ->name('customers.index');

    // Owner-only customer management.
    // Keep /customers/create before /customers/{customer}.
    Route::middleware(['role:OWNER'])->group(function () {
        Route::get('/customers/create', [CustomerController::class, 'create'])
            ->name('customers.create');

        Route::post('/customers', [CustomerController::class, 'store'])
            ->name('customers.store');

        Route::get('/archived-customers', [CustomerController::class, 'archived'])
            ->name('customers.archived');

        Route::get('/customers/{customer}/edit', [CustomerController::class, 'edit'])
            ->name('customers.edit');

        Route::put('/customers/{customer}', [CustomerController::class, 'update'])
            ->name('customers.update');

        Route::patch('/customers/{customer}/archive', [CustomerController::class, 'archive'])
            ->name('customers.archive');

        Route::patch('/customers/{customer}/restore', [CustomerController::class, 'restore'])
            ->name('customers.restore');
    });

    // Owner and Cashier: view a single customer.
    Route::get('/customers/{customer}', [CustomerController::class, 'show'])
        ->name('customers.show');
});