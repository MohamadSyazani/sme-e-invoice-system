<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\PublicVerificationController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\SupplierProfileController;
use App\Http\Middleware\OwnerAccess;
use Illuminate\Support\Facades\Route;

Route::get('/', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:10,1')
    ->name('login.submit');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::get('/verify/{uuid}', [PublicVerificationController::class, 'show'])
    ->middleware('throttle:30,1')
    ->name('invoice.verify');

Route::middleware('auth')->group(function () {

    Route::middleware([OwnerAccess::class])->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/api/ai-insights', [DashboardController::class, 'generateAiInsights'])->name('api.ai.insights');
        Route::post('/dashboard/expenses', [DashboardController::class, 'storeExpense'])->name('dashboard.expenses.store');
        Route::post('/dashboard/lhdn-consolidate', [DashboardController::class, 'consolidateLhdn'])->name('dashboard.lhdn.consolidate');
        Route::get('/dashboard/export-csv', [DashboardController::class, 'exportCsv'])->name('dashboard.export.csv');

        Route::get('/products', [ProductController::class, 'index'])->name('products.index');
        Route::get('/products/report', [ProductController::class, 'report'])->name('products.report');
        Route::get('/products/create', [ProductController::class, 'create'])->name('products.create');
        Route::post('/products/scan', [ProductController::class, 'scan'])->name('products.scan');
        Route::post('/products', [ProductController::class, 'store'])->name('products.store');
        Route::get('/products/{product}/edit', [ProductController::class, 'edit'])->name('products.edit');
        Route::put('/products/{product}', [ProductController::class, 'update'])->name('products.update');
        Route::post('/products/{product}/archive', [ProductController::class, 'archive'])->name('products.archive');
        Route::post('/products/{product}/restore', [ProductController::class, 'restore'])->name('products.restore');
        Route::post('/products/{product}/restock', [ProductController::class, 'restock'])->name('products.restock');

        Route::get('/customers/report', [CustomerController::class, 'report'])->name('customers.report');
        Route::post('/customers/{customer}/repay', [CustomerController::class, 'repayDebt'])->name('customers.repay');
        Route::post('/customers/{customer}/archive', [CustomerController::class, 'archive'])->name('customers.archive');
        Route::post('/customers/{customer}/restore', [CustomerController::class, 'restore'])->name('customers.restore');

        Route::get('/staff', [StaffController::class, 'index'])->name('staff.index');
        Route::get('/staff/audit-report', [StaffController::class, 'auditReport'])->name('staff.audit');
        Route::post('/staff', [StaffController::class, 'store'])->name('staff.store');
        Route::put('/staff/{user}', [StaffController::class, 'update'])->name('staff.update');
        Route::patch('/staff/{user}/toggle-status', [StaffController::class, 'toggleStatus'])->name('staff.toggle-status');
        Route::delete('/staff/{id}', [StaffController::class, 'destroy'])->name('staff.destroy');

        Route::get('/settings/supplier', [SupplierProfileController::class, 'edit'])->name('settings.supplier.edit');
        Route::put('/settings/supplier', [SupplierProfileController::class, 'update'])->name('settings.supplier.update');
    });

    Route::get('/pos', [PosController::class, 'index'])->name('pos');
    Route::post('/pos/checkout', [PosController::class, 'checkout'])->name('pos.checkout');
    Route::post('/pos/parse-ai-order', [PosController::class, 'parseAiOrder'])->name('pos.parse.ai');

    Route::get('/orders', [InvoiceController::class, 'index'])->name('orders.index');
    Route::get('/orders/report', [InvoiceController::class, 'report'])->name('orders.report');
    Route::post('/orders/{id}/send-telegram', [PosController::class, 'sendTelegram'])->name('invoice.telegram');
    Route::get('/invoice/{order}', [InvoiceController::class, 'show'])->name('invoice.show');
    Route::get('/invoice/{order}/pdf', [InvoiceController::class, 'downloadPdf'])->name('invoice.pdf');
    Route::get('/invoice/{order}/ubl', [InvoiceController::class, 'downloadUbl'])->name('invoice.ubl');
    Route::post('/invoice/{order}/resubmit', [InvoiceController::class, 'resubmit'])->name('invoice.resubmit');
    Route::post('/invoice/{order}/cancel', [InvoiceController::class, 'cancel'])->name('invoice.cancel');

    Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
    Route::post('/customers', [CustomerController::class, 'store'])->name('customers.store');
    Route::put('/customers/{customer}', [CustomerController::class, 'update'])->name('customers.update');
});
