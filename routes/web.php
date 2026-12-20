<?php

use App\Http\Controllers\AdjustmentNoteController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ConsolidatedEinvoiceController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\CustomerPortalController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EinvoiceRequestController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicEinvoiceRequestController;
use App\Http\Controllers\PublicVerificationController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\SupplierProfileController;
use App\Http\Middleware\OwnerAccess;
use Illuminate\Support\Facades\Route;

Route::get('/', [CustomerPortalController::class, 'index'])->name('portal.home');
Route::get('/about', [CustomerPortalController::class, 'about'])->name('portal.about');
Route::post('/portal/check-points', [CustomerPortalController::class, 'checkPoints'])
    ->middleware('throttle:20,1')
    ->name('portal.check-points');

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:10,1')
    ->name('login.submit');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::get('/verify/{uuid}', [PublicVerificationController::class, 'show'])
    ->middleware('throttle:30,1')
    ->name('invoice.verify');

Route::get('/claim/{token}', [PublicEinvoiceRequestController::class, 'show'])
    ->middleware('throttle:20,1')
    ->name('portal.claim.show');
Route::post('/claim/{token}', [PublicEinvoiceRequestController::class, 'store'])
    ->middleware('throttle:20,1')
    ->name('portal.claim.store');

Route::middleware(['auth', 'active', 'password.changed'])->group(function () {

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    Route::middleware([OwnerAccess::class])->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::post('/dashboard/expenses', [ExpenseController::class, 'store'])->name('dashboard.expenses.store');
        Route::put('/expenses/{expense}', [ExpenseController::class, 'update'])->name('expenses.update');
        Route::delete('/expenses/{expense}', [ExpenseController::class, 'destroy'])->name('expenses.destroy');
        Route::post('/dashboard/lhdn-consolidate', [DashboardController::class, 'consolidateLhdn'])->name('dashboard.lhdn.consolidate');
        Route::get('/dashboard/export-csv', [DashboardController::class, 'exportCsv'])->name('dashboard.export.csv');

        Route::get('/consolidation', [ConsolidatedEinvoiceController::class, 'index'])->name('consolidation.index');
        Route::post('/consolidation/submit', [ConsolidatedEinvoiceController::class, 'submit'])->name('consolidation.submit');
        Route::get('/consolidation/{batch}/ubl', [ConsolidatedEinvoiceController::class, 'ubl'])->name('consolidation.ubl');

        Route::get('/products/report', [ProductController::class, 'report'])->name('products.report');
        Route::get('/products/create', [ProductController::class, 'create'])->name('products.create');
        Route::post('/products/scan', [ProductController::class, 'scan'])
            ->middleware('throttle:10,1')
            ->name('products.scan');
        Route::post('/products/images/search', [ProductController::class, 'searchImages'])->name('products.images.search');
        Route::post('/products/images/import', [ProductController::class, 'importImage'])->name('products.images.import');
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

    Route::get('/products', [ProductController::class, 'index'])->name('products.index');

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
    Route::get('/invoice/{order}/adjust', [AdjustmentNoteController::class, 'create'])->name('invoice.adjust.create');
    Route::post('/invoice/{order}/adjust', [AdjustmentNoteController::class, 'store'])->name('invoice.adjust.store');

    Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
    Route::post('/customers', [CustomerController::class, 'store'])->name('customers.store');
    Route::put('/customers/{customer}', [CustomerController::class, 'update'])->name('customers.update');
    Route::get('/customers/einvoice-requests', [EinvoiceRequestController::class, 'index'])->name('customers.einvoice-requests.index');
    Route::post('/customers/einvoice-requests/{einvoiceRequest}/approve', [EinvoiceRequestController::class, 'approve'])->name('customers.einvoice-requests.approve');
    Route::post('/customers/einvoice-requests/{einvoiceRequest}/reject', [EinvoiceRequestController::class, 'reject'])->name('customers.einvoice-requests.reject');
});
