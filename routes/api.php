<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BrandController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\ExpenseController;
use App\Http\Controllers\Api\InventoryController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\PurchaseController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\SaleController;
use App\Http\Controllers\Api\SettingController;
use App\Http\Controllers\Api\SupplierController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

// --- Auth (Public) ---
Route::post('/login',  [AuthController::class, 'login']);

// --- Protected Routes ---
Route::middleware('auth:sanctum')->group(function () {

    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me',      [AuthController::class, 'me']);

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index']);

    // Categories
    Route::apiResource('categories', CategoryController::class);

    // Brands
    Route::apiResource('brands', BrandController::class);

    // Products
    Route::get('/products/barcode', [ProductController::class, 'findByBarcode']);
    Route::apiResource('products', ProductController::class);

    // Customers
    Route::get('/customers/{customer}/sales',   [CustomerController::class, 'sales']);
    Route::post('/customers/{customer}/payment',[CustomerController::class, 'addPayment']);
    Route::apiResource('customers', CustomerController::class);

    // Suppliers
    Route::post('/suppliers/{supplier}/payment', [SupplierController::class, 'addPayment']);
    Route::apiResource('suppliers', SupplierController::class);

    // Expenses
    Route::get('/expenses/report', [ExpenseController::class, 'report']);
    Route::apiResource('expenses', ExpenseController::class);

    // Purchases
    Route::apiResource('purchases', PurchaseController::class)->except(['update']);

    // Sales (POS)
    Route::get('/sales/held',           [SaleController::class, 'heldSales']);
    Route::apiResource('sales', SaleController::class)->except(['update']);

    // Inventory
    Route::get('/inventory/stock',   [InventoryController::class, 'stock']);
    Route::post('/inventory/adjust', [InventoryController::class, 'adjust']);
    Route::get('/inventory/history', [InventoryController::class, 'history']);

    // Reports
    Route::get('/reports/sales',    [ReportController::class, 'sales']);
    Route::get('/reports/profit',   [ReportController::class, 'profit']);
    Route::get('/reports/stock',    [ReportController::class, 'stock']);
    Route::get('/reports/expenses', [ReportController::class, 'expenses']);

    // Settings
    Route::get('/settings',  [SettingController::class, 'index']);
    Route::post('/settings', [SettingController::class, 'update']);

    // Users (Admin only in frontend; protected by role check in React)
    Route::apiResource('users', UserController::class)->except(['show']);
});
