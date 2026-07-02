<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\BrandController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\SupplierController;
use App\Http\Controllers\Admin\PurchaseController;
use App\Http\Controllers\Admin\SaleController;
use App\Http\Controllers\Admin\ReturnController;
use App\Http\Controllers\Admin\ExpenseController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\BarcodeController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\SearchController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

// Auth routes (login, register, password reset, logout)
require __DIR__.'/auth.php';

// Profile routes (must be outside admin prefix for named routes)
Route::middleware(['auth'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Admin routes
Route::middleware(['auth', 'verified'])->prefix('admin')->name('admin.')->group(function () {
    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Categories
    Route::resource('categories', CategoryController::class);

    // Brands
    Route::resource('brands', BrandController::class);

    // Products
    Route::resource('products', ProductController::class);

    // Customers
    Route::resource('customers', CustomerController::class);

    // Suppliers
    Route::resource('suppliers', SupplierController::class);

    // Purchases
    Route::resource('purchases', PurchaseController::class)->except(['edit', 'update']);

    // Sales
    Route::get('/sales/pos', [SaleController::class, 'pos'])->name('sales.pos');
    Route::get('/sales/{sale}/invoice', [SaleController::class, 'invoice'])->name('sales.invoice');
    Route::resource('sales', SaleController::class)->except(['edit', 'update']);

    // Returns
    Route::get('/returns/sales', [ReturnController::class, 'salesReturn'])->name('returns.sales');
    Route::post('/returns/sales', [ReturnController::class, 'storeSalesReturn'])->name('returns.sales.store');
    Route::get('/returns/purchases', [ReturnController::class, 'purchaseReturn'])->name('returns.purchases');
    Route::post('/returns/purchases', [ReturnController::class, 'storePurchaseReturn'])->name('returns.purchases.store');

    // Expenses
    Route::resource('expenses', ExpenseController::class);

    // Reports
    Route::get('/reports/sales', [ReportController::class, 'sales'])->name('reports.sales');
    Route::get('/reports/profit', [ReportController::class, 'profit'])->name('reports.profit');
    Route::get('/reports/stock', [ReportController::class, 'stock'])->name('reports.stock');
    Route::get('/reports/expenses', [ReportController::class, 'expenses'])->name('reports.expenses');

    // Users (admin only)
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::put('/users/{user}/role', [UserController::class, 'updateRole'])->name('users.updateRole');

    // Settings
    Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
    Route::post('/settings', [SettingController::class, 'update'])->name('settings.update');

    // Barcode
    Route::get('/barcode/generate', [BarcodeController::class, 'generate'])->name('barcode.generate');
    Route::get('/barcode/search', [BarcodeController::class, 'search'])->name('barcode.search');
    Route::post('/barcode/search', [BarcodeController::class, 'searchProduct'])->name('barcode.search.product');

    // Search (AJAX)
    Route::get('/search/products', [SearchController::class, 'products'])->name('search.products');
    Route::get('/search/customers', [SearchController::class, 'customers'])->name('search.customers');
    Route::get('/search/suppliers', [SearchController::class, 'suppliers'])->name('search.suppliers');
});

// Redirect /dashboard to admin dashboard
Route::middleware(['auth'])->get('/dashboard', function () {
    return redirect()->route('admin.dashboard');
});
