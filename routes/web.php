<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\BrandController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\CustomerController;
use App\Http\Controllers\Admin\SupplierController;
use App\Http\Controllers\Admin\PurchaseController;
use App\Http\Controllers\Admin\BiltyController;
use App\Http\Controllers\Admin\GoodsReceiptController;
use App\Http\Controllers\Admin\SaleController;
use App\Http\Controllers\Admin\ReturnController;
use App\Http\Controllers\Admin\ReturnExchangeController;
use App\Http\Controllers\Admin\ExpenseController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\BarcodeController;
use App\Http\Controllers\Admin\WarehouseController;
use App\Http\Controllers\Admin\StockTransferController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\FinanceController;
use App\Http\Controllers\Admin\AccountController;
use App\Http\Controllers\Admin\StockAdjustmentController;
use App\Http\Controllers\Admin\SearchController;
use App\Http\Controllers\Admin\QuickSearchController;
use App\Http\Controllers\Admin\AiChatController;
use App\Http\Controllers\Admin\AiManagementController;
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

    // Command palette (Ctrl + K) live search — permission aware
    Route::get('/quick-search', [QuickSearchController::class, 'index'])->name('quick-search');

    // Categories
    Route::resource('categories', CategoryController::class);

    // Brands
    Route::resource('brands', BrandController::class);

    // Products
    Route::get('/products/{product}/stock-history', [ProductController::class, 'stockHistory'])->name('products.stockHistory');
    Route::resource('products', ProductController::class);

    // Customers & Customer Recoveries
    Route::get('/customers/deleted', [CustomerController::class, 'deleted'])->name('customers.deleted');
    Route::post('/customers/{customer}/restore', [CustomerController::class, 'restore'])->withTrashed()->name('customers.restore');
    Route::post('/customers/{customer}/payment', [CustomerController::class, 'addPayment'])->name('customers.payment');
    Route::resource('customers', CustomerController::class);

    // Suppliers & Supplier Payments
    Route::get('/suppliers/deleted', [SupplierController::class, 'deleted'])->name('suppliers.deleted');
    Route::post('/suppliers/{supplier}/restore', [SupplierController::class, 'restore'])->withTrashed()->name('suppliers.restore');
    Route::post('/suppliers/{supplier}/payment', [SupplierController::class, 'addPayment'])->name('suppliers.payment');
    Route::resource('suppliers', SupplierController::class);

    // Purchases (transit, bilty dispatch and goods receiving)
    Route::get('/purchases/{purchase}/receive', [GoodsReceiptController::class, 'create'])->name('purchases.receive');
    Route::post('/purchases/{purchase}/receive', [GoodsReceiptController::class, 'store'])->name('purchases.receive.store');
    Route::resource('purchases', PurchaseController::class);

    // Bilty / Dispatch management
    Route::get('/bilties/{bilty}/print', [BiltyController::class, 'print'])->name('bilties.print');
    Route::resource('bilties', BiltyController::class);

    // Goods Receiving Notes
    Route::get('/grn/{goodsReceipt}/print', [GoodsReceiptController::class, 'print'])->name('grn.print');
    Route::resource('grn', GoodsReceiptController::class)->only(['index', 'show', 'destroy'])
        ->parameters(['grn' => 'goodsReceipt']);

    // Sales
    Route::get('/sales/pos', [SaleController::class, 'pos'])->name('sales.pos');
    Route::get('/sales/held', [SaleController::class, 'heldSales'])->name('sales.held');
    Route::post('/sales/hold', [SaleController::class, 'holdSale'])->name('sales.hold');
    Route::get('/sales/held/{saleHold}', [SaleController::class, 'showHeldSale'])->name('sales.held.show');
    Route::delete('/sales/held/{saleHold}', [SaleController::class, 'destroyHeldSale'])->name('sales.held.destroy');
    Route::get('/sales/{sale}/invoice', [SaleController::class, 'invoice'])->name('sales.invoice');
    Route::resource('sales', SaleController::class);

    // Returns
    Route::get('/returns/sales', [ReturnController::class, 'salesReturn'])->name('returns.sales');
    Route::post('/returns/sales', [ReturnController::class, 'storeSalesReturn'])->name('returns.sales.store');
    Route::get('/returns/purchases', [ReturnController::class, 'purchaseReturn'])->name('returns.purchases');
    Route::post('/returns/purchases', [ReturnController::class, 'storePurchaseReturn'])->name('returns.purchases.store');

    // New returns without a bill + exchanges
    Route::get('/returns/sales/new', [ReturnExchangeController::class, 'newSalesReturn'])->name('returns.sales.new');
    Route::post('/returns/sales/new', [ReturnExchangeController::class, 'storeNewSalesReturn'])->name('returns.sales.new.store');
    Route::get('/returns/sales/exchange', [ReturnExchangeController::class, 'salesExchange'])->name('returns.sales.exchange');
    Route::post('/returns/sales/exchange', [ReturnExchangeController::class, 'storeSalesExchange'])->name('returns.sales.exchange.store');
    Route::get('/returns/purchases/new', [ReturnExchangeController::class, 'newPurchaseReturn'])->name('returns.purchases.new');
    Route::post('/returns/purchases/new', [ReturnExchangeController::class, 'storeNewPurchaseReturn'])->name('returns.purchases.new.store');
    Route::get('/returns/purchases/exchange', [ReturnExchangeController::class, 'purchaseExchange'])->name('returns.purchases.exchange');
    Route::post('/returns/purchases/exchange', [ReturnExchangeController::class, 'storePurchaseExchange'])->name('returns.purchases.exchange.store');

    // Expenses
    Route::resource('expenses', ExpenseController::class);

    // Finance & Accounts Management
    Route::prefix('finance')->name('finance.')->group(function () {
        Route::get('/dashboard', [FinanceController::class, 'dashboard'])->name('dashboard');
        Route::get('/statement', [FinanceController::class, 'statement'])->name('statement');
        
        // Payment In (Customer Recovery / Inflow)
        Route::get('/payment-in', [FinanceController::class, 'paymentInIndex'])->name('payment-in.index');
        Route::get('/payment-in/create', [FinanceController::class, 'paymentInCreate'])->name('payment-in.create');
        Route::post('/payment-in', [FinanceController::class, 'paymentInStore'])->name('payment-in.store');
        Route::get('/payment-in/{transaction}/edit', [FinanceController::class, 'paymentInEdit'])->name('payment-in.edit');
        Route::put('/payment-in/{transaction}', [FinanceController::class, 'paymentInUpdate'])->name('payment-in.update');

        // Payment Out (Supplier Payment / Outflow)
        Route::get('/payment-out', [FinanceController::class, 'paymentOutIndex'])->name('payment-out.index');
        Route::get('/payment-out/create', [FinanceController::class, 'paymentOutCreate'])->name('payment-out.create');
        Route::post('/payment-out', [FinanceController::class, 'paymentOutStore'])->name('payment-out.store');
        Route::get('/payment-out/{transaction}/edit', [FinanceController::class, 'paymentOutEdit'])->name('payment-out.edit');
        Route::put('/payment-out/{transaction}', [FinanceController::class, 'paymentOutUpdate'])->name('payment-out.update');

        // Fund Transfers
        Route::get('/transfers', [FinanceController::class, 'transferIndex'])->name('transfers.index');
        Route::get('/transfers/create', [FinanceController::class, 'transferCreate'])->name('transfers.create');
        Route::post('/transfers', [FinanceController::class, 'transferStore'])->name('transfers.store');

        // Printable Voucher & Delete
        Route::get('/voucher/{transaction}', [FinanceController::class, 'voucher'])->name('voucher');
        Route::delete('/transaction/{transaction}', [FinanceController::class, 'destroy'])->name('transaction.destroy');

        // Accounts (Cash & Bank Accounts)
        Route::get('/accounts/deleted', [AccountController::class, 'deleted'])->name('accounts.deleted');
        Route::post('/accounts/{account}/restore', [AccountController::class, 'restore'])->withTrashed()->name('accounts.restore');
        Route::resource('accounts', AccountController::class);
    });

    // Reports
    Route::get('/reports/sales', [ReportController::class, 'sales'])->name('reports.sales');
    Route::get('/reports/purchases', [ReportController::class, 'purchases'])->name('reports.purchases');
    Route::get('/reports/purchase-transit', [ReportController::class, 'purchaseTransit'])->name('reports.purchase-transit');
    Route::get('/reports/business-summary', [ReportController::class, 'businessSummary'])->name('reports.business-summary');
    Route::get('/reports/cashbook', [ReportController::class, 'cashbook'])->name('reports.cashbook');
    Route::get('/reports/profit', [ReportController::class, 'profit'])->name('reports.profit');
    Route::get('/reports/stock', [ReportController::class, 'stock'])->name('reports.stock');
    Route::get('/reports/expenses', [ReportController::class, 'expenses'])->name('reports.expenses');
    Route::get('/reports/customer-ledger', [ReportController::class, 'customerLedger'])->name('reports.customer-ledger');
    Route::get('/reports/vendor-ledger', [ReportController::class, 'vendorLedger'])->name('reports.vendor-ledger');
    Route::get('/reports/account-statement', [FinanceController::class, 'statement'])->name('reports.account-statement');

    // Roles & Permissions
    Route::resource('roles', RoleController::class)->except(['show']);

    // Users Management
    Route::resource('users', UserController::class);
    Route::post('/users/{user}/toggle-status', [UserController::class, 'toggleStatus'])->name('users.toggle-status');

    // Settings
    Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
    Route::post('/settings', [SettingController::class, 'update'])->name('settings.update');

    // Barcode
    Route::get('/barcode/generate', [BarcodeController::class, 'generate'])->name('barcode.generate');
    Route::get('/barcode/search', [BarcodeController::class, 'search'])->name('barcode.search');
    Route::post('/barcode/search', [BarcodeController::class, 'searchProduct'])->name('barcode.search.product');

    // Warehouses & Warehouse Stock
    Route::get('/warehouses/stock', [WarehouseController::class, 'stock'])->name('warehouses.stock');
    Route::resource('warehouses', WarehouseController::class);

    // Stock Transfers
    Route::get('/stock-transfers', [StockTransferController::class, 'index'])->name('stock-transfers.index');
    Route::get('/stock-transfers/create', [StockTransferController::class, 'create'])->name('stock-transfers.create');
    Route::post('/stock-transfers', [StockTransferController::class, 'store'])->name('stock-transfers.store');

    // Stock Adjustments
    Route::get('/stock-adjustments', [StockAdjustmentController::class, 'index'])->name('stock-adjustments.index');
    Route::post('/stock-adjustments', [StockAdjustmentController::class, 'store'])->name('stock-adjustments.store');

    // AI Assistant (AJAX, Groq) & Management
    Route::get('/ai/manage', [AiManagementController::class, 'index'])->name('ai.manage');
    Route::post('/ai/manage', [AiManagementController::class, 'update'])->name('ai.manage.update');
    Route::post('/ai/chat', [AiChatController::class, 'chat'])->name('ai.chat');
    Route::get('/ai/history', [AiChatController::class, 'history'])->name('ai.history');
    Route::delete('/ai/history', [AiChatController::class, 'clearHistory'])->name('ai.history.clear');
    Route::post('/ai/transcribe', [AiChatController::class, 'transcribe'])->name('ai.transcribe');
    Route::post('/ai/scan-receipt', [AiChatController::class, 'scanReceipt'])->name('ai.scan-receipt');
    Route::post('/ai/actions/{proposal}/confirm', [AiChatController::class, 'confirm'])->name('ai.actions.confirm');
    Route::post('/ai/actions/{proposal}/cancel', [AiChatController::class, 'cancel'])->name('ai.actions.cancel');

    // Search (AJAX)
    Route::get('/search/products', [SearchController::class, 'products'])->name('search.products');
    Route::get('/search/customers', [SearchController::class, 'customers'])->name('search.customers');
    Route::get('/search/suppliers', [SearchController::class, 'suppliers'])->name('search.suppliers');
});

// Redirect /dashboard to admin dashboard
Route::middleware(['auth'])->get('/dashboard', function () {
    return redirect()->route('admin.dashboard');
});

// Management software entry point
Route::get('/software', function () {
    return auth()->check()
        ? redirect()->route('admin.dashboard')
        : redirect()->route('login');
})->name('software');
