<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Purchase;
use App\Models\Expense;
use App\Models\Product;
use App\Models\ProductReturn;
use App\Models\Warehouse;
use App\Models\Customer;
use App\Models\Supplier;
use App\Models\Payment;
use App\Models\Category;
use App\Models\Brand;
use App\Models\Account;
use App\Models\FinanceTransaction;
use App\Models\PurchaseItem;
use App\Models\Bilty;
use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptItem;
use App\Services\PurchaseTransitService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:reports.sales')->only(['sales']);
        $this->middleware('permission:reports.purchases')->only(['purchases', 'purchaseTransit']);
        $this->middleware('permission:reports.profit')->only(['profit']);
        $this->middleware('permission:reports.business_summary')->only(['businessSummary']);
        $this->middleware('permission:reports.cashbook')->only(['cashbook']);
        $this->middleware('permission:reports.stock')->only(['stock']);
        $this->middleware('permission:reports.expenses')->only(['expenses']);
        $this->middleware('permission:reports.customer_ledger')->only(['customerLedger']);
        $this->middleware('permission:reports.vendor_ledger')->only(['vendorLedger']);
    }
    public function sales(Request $request)
    {
        $query = Sale::with('customer', 'warehouse');
        if (!$request->boolean('include_cancelled')) {
            $query->where('is_cancelled', false);
        }
        if ($request->filled('from')) $query->whereDate('sale_date', '>=', $request->from);
        if ($request->filled('to')) $query->whereDate('sale_date', '<=', $request->to);
        if ($request->filled('warehouse_id')) $query->where('warehouse_id', $request->warehouse_id);

        $sales = $query->latest()->get();
        $totalSales = $sales->sum('total');
        $totalPaid = $sales->sum('paid_amount');
        $totalDue = $totalSales - $totalPaid;
        $totalDiscount = $sales->sum('discount');

        $warehouses = Warehouse::where('status', true)->orWhere('status', 'active')->get();

        return view('reports.sales', compact('sales', 'totalSales', 'totalPaid', 'totalDue', 'totalDiscount', 'warehouses'));
    }

    public function profit(Request $request)
    {
        $query = SaleItem::select('sale_items.*')
            ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->join('products', 'sale_items.product_id', '=', 'products.id')
            ->where('sales.is_cancelled', false)
            ->where('sales.is_held', false)
            ->with([
                'sale.customer',
                'sale.warehouse',
                'product.category',
                'product.brand',
                'variant',
            ]);

        // Date & Time filtering
        if ($request->filled('from') && $request->filled('from_time')) {
            $fromTime = strlen($request->from_time) === 5 ? $request->from_time . ':00' : $request->from_time;
            $query->where(function ($q) use ($request, $fromTime) {
                $q->whereDate('sales.sale_date', '>', $request->from)
                    ->orWhere(function ($q2) use ($request, $fromTime) {
                        $q2->whereDate('sales.sale_date', '=', $request->from)
                            ->whereTime('sales.created_at', '>=', $fromTime);
                    });
            });
        } elseif ($request->filled('from')) {
            $query->whereDate('sales.sale_date', '>=', $request->from);
        } elseif ($request->filled('from_time')) {
            $fromTime = strlen($request->from_time) === 5 ? $request->from_time . ':00' : $request->from_time;
            $query->whereTime('sales.created_at', '>=', $fromTime);
        }

        if ($request->filled('to') && $request->filled('to_time')) {
            $toTime = strlen($request->to_time) === 5 ? $request->to_time . ':59' : $request->to_time;
            $query->where(function ($q) use ($request, $toTime) {
                $q->whereDate('sales.sale_date', '<', $request->to)
                    ->orWhere(function ($q2) use ($request, $toTime) {
                        $q2->whereDate('sales.sale_date', '=', $request->to)
                            ->whereTime('sales.created_at', '<=', $toTime);
                    });
            });
        } elseif ($request->filled('to')) {
            $query->whereDate('sales.sale_date', '<=', $request->to);
        } elseif ($request->filled('to_time')) {
            $toTime = strlen($request->to_time) === 5 ? $request->to_time . ':59' : $request->to_time;
            $query->whereTime('sales.created_at', '<=', $toTime);
        }

        // Entity filters
        if ($request->filled('warehouse_id')) {
            $query->where('sales.warehouse_id', $request->warehouse_id);
        }
        if ($request->filled('product_id')) {
            $query->where('sale_items.product_id', $request->product_id);
        }
        if ($request->filled('category_id')) {
            $query->where('products.category_id', $request->category_id);
        }
        if ($request->filled('customer_id')) {
            if ($request->customer_id === 'walkin') {
                $query->whereNull('sales.customer_id');
            } else {
                $query->where('sales.customer_id', $request->customer_id);
            }
        }
        if ($request->filled('sale_id')) {
            $query->where('sales.id', $request->sale_id);
        }
        if ($request->filled('supplier_id')) {
            $supplierId = $request->supplier_id;
            $query->whereExists(function ($sub) use ($supplierId) {
                $sub->select(DB::raw(1))
                    ->from('purchase_items')
                    ->join('purchases', 'purchase_items.purchase_id', '=', 'purchases.id')
                    ->whereColumn('purchase_items.product_id', 'sale_items.product_id')
                    ->where('purchases.supplier_id', $supplierId)
                    ->where('purchases.is_cancelled', false);
            });
        }
        if ($request->filled('search')) {
            $s = trim($request->search);
            $query->where(function ($q) use ($s) {
                $q->where('sales.invoice_number', 'like', "%{$s}%")
                    ->orWhere('products.name', 'like', "%{$s}%")
                    ->orWhere('products.barcode', 'like', "%{$s}%")
                    ->orWhereExists(function ($sub) use ($s) {
                        $sub->select(DB::raw(1))
                            ->from('customers')
                            ->whereColumn('customers.id', 'sales.customer_id')
                            ->where('customers.name', 'like', "%{$s}%");
                    });
            });
        }

        $items = $query->orderByDesc('sales.sale_date')
            ->orderByDesc('sales.created_at')
            ->orderByDesc('sale_items.id')
            ->get();

        // Map product_id => latest/all vendor names in a single query
        $productIds = $items->pluck('product_id')->unique()->filter()->values();
        $productVendors = [];
        if ($productIds->isNotEmpty()) {
            $vendorRows = DB::table('purchase_items')
                ->join('purchases', 'purchase_items.purchase_id', '=', 'purchases.id')
                ->join('suppliers', 'purchases.supplier_id', '=', 'suppliers.id')
                ->whereIn('purchase_items.product_id', $productIds)
                ->where('purchases.is_cancelled', false)
                ->orderByDesc('purchases.purchase_date')
                ->orderByDesc('purchases.id')
                ->select('purchase_items.product_id', 'suppliers.id as supplier_id', 'suppliers.name as supplier_name')
                ->get();

            foreach ($vendorRows as $vr) {
                if (!isset($productVendors[$vr->product_id])) {
                    $productVendors[$vr->product_id] = [
                        'primary_id' => $vr->supplier_id,
                        'primary_name' => $vr->supplier_name,
                        'names' => [],
                    ];
                }
                if (!in_array($vr->supplier_name, $productVendors[$vr->product_id]['names'], true)) {
                    $productVendors[$vr->product_id]['names'][] = $vr->supplier_name;
                }
            }
        }

        $profitStatus = $request->input('profit_status');
        $rows = collect();

        foreach ($items as $item) {
            $revenue = (float) $item->total;
            $unitCost = ($item->variant && (float) $item->variant->purchase_price > 0)
                ? (float) $item->variant->purchase_price
                : (float) ($item->product->purchase_price ?? 0);
            $qty = (float) $item->quantity;
            $cost = $qty * $unitCost;
            $profit = $revenue - $cost;
            $margin = $revenue > 0 ? ($profit / $revenue) * 100 : 0;

            if ($profitStatus === 'profit' && $profit <= 0) {
                continue;
            }
            if ($profitStatus === 'loss' && $profit >= 0) {
                continue;
            }

            $vInfo = $productVendors[$item->product_id] ?? null;
            $vendorLabel = $vInfo ? implode(', ', $vInfo['names']) : 'No Vendor';

            $saleDate = $item->sale?->sale_date;
            $saleTime = $item->sale?->created_at ? $item->sale->created_at->format('h:i A') : '';
            $saleDateFormatted = $saleDate ? \Carbon\Carbon::parse($saleDate)->format('d M Y') : '-';

            $rows->push([
                'sale_id' => $item->sale_id,
                'invoice_number' => $item->sale?->invoice_number ?? '-',
                'sale_url' => $item->sale ? route('admin.sales.show', $item->sale_id) : null,
                'sale_date' => $saleDate ?? '',
                'sale_date_formatted' => $saleDateFormatted,
                'sale_time' => $saleTime,
                'customer_id' => $item->sale?->customer_id ?? 'walkin',
                'customer_name' => $item->sale?->customer?->name ?? 'Walk-in Customer',
                'warehouse_name' => $item->sale?->warehouse?->name ?? 'Main Shop',
                'product_id' => $item->product_id,
                'product_name' => $item->product?->name ?? 'Deleted Product',
                'variant_name' => $item->variant?->name,
                'barcode' => $item->product?->barcode ?? '-',
                'category_id' => $item->product?->category_id ?? 0,
                'category_name' => $item->product?->category?->name ?? 'Uncategorized',
                'brand_name' => $item->product?->brand?->name ?? '-',
                'vendor_id' => $vInfo['primary_id'] ?? 0,
                'vendor_primary' => $vInfo['primary_name'] ?? 'No Vendor',
                'vendor_names' => $vendorLabel,
                'qty' => $qty,
                'unit' => $item->unit ?: ($item->product?->unit ?: 'pc'),
                'unit_price' => (float) $item->price,
                'unit_cost' => $unitCost,
                'revenue' => $revenue,
                'cost' => $cost,
                'profit' => $profit,
                'margin' => $margin,
            ]);
        }

        $totalRevenue = $rows->sum('revenue');
        $totalCost = $rows->sum('cost');
        $totalProfit = $rows->sum('profit');
        $totalQty = $rows->sum('qty');
        $totalItemsCount = $rows->count();
        $uniqueSalesCount = $rows->pluck('sale_id')->unique()->count();

        $totalExpenses = (float) Expense::when($request->filled('from'), fn($q) => $q->whereDate('expense_date', '>=', $request->from))
            ->when($request->filled('to'), fn($q) => $q->whereDate('expense_date', '<=', $request->to))
            ->sum('amount');

        $netProfit = $totalProfit - $totalExpenses;
        $grossMargin = $totalRevenue > 0 ? ($totalProfit / $totalRevenue) * 100 : 0;

        $groupBy = $request->input('group_by', 'item');
        if (!in_array($groupBy, ['item', 'sale', 'product', 'category', 'customer', 'vendor', 'datetime'], true)) {
            $groupBy = 'item';
        }

        $groupedRows = collect();
        if ($groupBy !== 'item') {
            $keyField = match ($groupBy) {
                'sale' => 'sale_id',
                'product' => 'product_id',
                'category' => 'category_id',
                'customer' => 'customer_id',
                'vendor' => 'vendor_id',
                'datetime' => 'sale_date',
            };

            $groupedRows = $rows->groupBy($keyField)->map(function ($group) use ($groupBy) {
                $first = $group->first();
                $rev = $group->sum('revenue');
                $cst = $group->sum('cost');
                $prf = $group->sum('profit');
                return [
                    'label' => match ($groupBy) {
                        'sale' => $first['invoice_number'],
                        'product' => $first['product_name'],
                        'category' => $first['category_name'],
                        'customer' => $first['customer_name'],
                        'vendor' => $first['vendor_primary'],
                        'datetime' => $first['sale_date_formatted'],
                    },
                    'sub_label' => match ($groupBy) {
                        'sale' => $first['sale_date_formatted'] . ($first['sale_time'] ? ' • ' . $first['sale_time'] : '') . ' • ' . $first['customer_name'],
                        'product' => $first['category_name'] . ' • ' . $first['vendor_primary'],
                        'category' => $group->pluck('product_id')->unique()->count() . ' products',
                        'customer' => $group->pluck('sale_id')->unique()->count() . ' invoices',
                        'vendor' => $group->pluck('product_id')->unique()->count() . ' products',
                        'datetime' => $group->pluck('sale_id')->unique()->count() . ' invoices',
                    },
                    'sale_url' => $groupBy === 'sale' ? $first['sale_url'] : null,
                    'warehouse_name' => $first['warehouse_name'],
                    'invoices_count' => $group->pluck('sale_id')->unique()->count(),
                    'items_count' => $group->count(),
                    'qty' => $group->sum('qty'),
                    'revenue' => $rev,
                    'cost' => $cst,
                    'profit' => $prf,
                    'margin' => $rev > 0 ? ($prf / $rev) * 100 : 0,
                ];
            })->sortByDesc('profit')->values();
        }

        $warehouses = Warehouse::where('status', true)->orWhere('status', 'active')->get();
        $categories = Category::orderBy('name')->get();
        $products = Product::orderBy('name')->get(['id', 'name', 'barcode']);
        $customers = Customer::orderBy('name')->get(['id', 'name']);
        $suppliers = Supplier::orderBy('name')->get(['id', 'name']);
        $recentSales = Sale::where('is_cancelled', false)
            ->where('is_held', false)
            ->latest('sale_date')
            ->latest('id')
            ->take(200)
            ->get(['id', 'invoice_number', 'sale_date']);

        return view('reports.profit', compact(
            'rows',
            'groupedRows',
            'groupBy',
            'totalRevenue',
            'totalCost',
            'totalProfit',
            'totalExpenses',
            'netProfit',
            'grossMargin',
            'totalQty',
            'totalItemsCount',
            'uniqueSalesCount',
            'warehouses',
            'categories',
            'products',
            'customers',
            'suppliers',
            'recentSales'
        ));
    }

    public function stock(Request $request)
    {
        $query = Product::with(['category', 'brand', 'warehouseStock.warehouse', 'activeVariants']);

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                  ->orWhere('barcode', 'like', "%{$s}%")
                  ->orWhere('fabric', 'like', "%{$s}%")
                  ->orWhere('color', 'like', "%{$s}%");
            });
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('brand_id')) {
            $query->where('brand_id', $request->brand_id);
        }

        if ($request->filled('status')) {
            if ($request->status === 'out') {
                $query->where('quantity', '<=', 0);
            } elseif ($request->status === 'low') {
                $query->where('quantity', '>', 0)->whereColumn('quantity', '<=', 'min_stock_alert');
            } elseif ($request->status === 'in') {
                $query->whereColumn('quantity', '>', 'min_stock_alert');
            }
        }

        $products = $query->get();

        // Summary KPIs
        $totalProductsCount = Product::count();
        $filteredProductsCount = $products->count();
        $totalStockUnits = $products->sum('quantity');
        $totalCostValue = (float) $products->sum(fn($p) => (float)$p->quantity * (float)$p->purchase_price);
        $totalRetailValue = (float) $products->sum(fn($p) => (float)$p->quantity * (float)$p->selling_price);
        $potentialProfit = max(0, $totalRetailValue - $totalCostValue);
        $lowStockCount = Product::where('quantity', '>', 0)->whereColumn('quantity', '<=', 'min_stock_alert')->count();
        $outOfStockCount = Product::where('quantity', '<=', 0)->count();

        $warehouses = Warehouse::where('status', true)->orWhere('status', 'active')->get();
        $categories = Category::orderBy('name')->get();
        $brands = Brand::orderBy('name')->get();
        $selectedWarehouse = $request->warehouse_id;

        return view('reports.stock', compact(
            'products', 'totalProductsCount', 'filteredProductsCount', 'totalStockUnits',
            'totalCostValue', 'totalRetailValue', 'potentialProfit',
            'lowStockCount', 'outOfStockCount',
            'warehouses', 'categories', 'brands', 'selectedWarehouse'
        ));
    }

    public function expenses(Request $request)
    {
        $query = Expense::query();
        if ($request->filled('from')) $query->whereDate('expense_date', '>=', $request->from);
        if ($request->filled('to')) $query->whereDate('expense_date', '<=', $request->to);
        if ($request->filled('category')) $query->where('category', $request->category);

        $expenses = $query->latest()->get();
        $totalExpenses = $expenses->sum('amount');
        $categoryTotals = $expenses->groupBy('category')->map(fn($items) => $items->sum('amount'));
        $categories = Expense::distinct('category')->pluck('category');

        return view('reports.expenses', compact('expenses', 'totalExpenses', 'categoryTotals', 'categories'));
    }

    public function purchaseTransit(Request $request)
    {
        $transit = app(PurchaseTransitService::class);

        $base = Purchase::with(['supplier', 'warehouse', 'items.product', 'items.variant', 'bilties'])
            ->where('is_cancelled', false);

        if ($request->filled('supplier_id')) {
            $base->where('supplier_id', $request->supplier_id);
        }
        if ($request->filled('status')) {
            $base->where('status', $request->status);
        }
        if ($request->filled('transport_company')) {
            $company = $request->transport_company;
            $base->whereHas('bilties', fn ($b) => $b->where('transport_company', 'like', '%' . $company . '%'));
        }
        if ($request->filled('from')) {
            $base->whereDate('purchase_date', '>=', $request->from);
        }
        if ($request->filled('to')) {
            $base->whereDate('purchase_date', '<=', $request->to);
        }

        $purchases = $base->latest('purchase_date')->latest('id')->get();

        $rows = $purchases->map(fn ($purchase) => [
            'purchase' => $purchase,
            'totals' => $transit->totals($purchase),
        ]);

        $biltyQuery = Bilty::with(['purchases.supplier', 'purchases.items']);
        if ($request->filled('transport_company')) {
            $biltyQuery->where('transport_company', 'like', '%' . $request->transport_company . '%');
        }
        if ($request->filled('supplier_id')) {
            $biltyQuery->whereHas('purchases', fn ($p) => $p->where('supplier_id', $request->supplier_id));
        }
        if ($request->filled('from')) {
            $biltyQuery->whereDate('dispatch_date', '>=', $request->from);
        }
        if ($request->filled('to')) {
            $biltyQuery->whereDate('dispatch_date', '<=', $request->to);
        }
        $bilties = $biltyQuery->latest('dispatch_date')->get();

        $receiptQuery = GoodsReceipt::with(['purchase.supplier', 'bilty', 'items.product', 'items.variant']);
        if ($request->filled('from')) {
            $receiptQuery->whereDate('receipt_date', '>=', $request->from);
        }
        if ($request->filled('to')) {
            $receiptQuery->whereDate('receipt_date', '<=', $request->to);
        }
        $receipts = $receiptQuery->latest('receipt_date')->get();

        $damagedLines = GoodsReceiptItem::with(['product', 'variant', 'receipt.purchase.supplier'])
            ->where('damaged_quantity', '>', 0)
            ->when($request->filled('from'), fn ($q) => $q->whereHas('receipt', fn ($r) => $r->whereDate('receipt_date', '>=', $request->from)))
            ->when($request->filled('to'), fn ($q) => $q->whereHas('receipt', fn ($r) => $r->whereDate('receipt_date', '<=', $request->to)))
            ->get();

        $shortLines = GoodsReceiptItem::with(['product', 'variant', 'receipt.purchase.supplier'])
            ->where('short_quantity', '>', 0)
            ->when($request->filled('from'), fn ($q) => $q->whereHas('receipt', fn ($r) => $r->whereDate('receipt_date', '>=', $request->from)))
            ->when($request->filled('to'), fn ($q) => $q->whereHas('receipt', fn ($r) => $r->whereDate('receipt_date', '<=', $request->to)))
            ->get();

        $transportByCompany = $bilties->groupBy(fn ($b) => $b->transport_company ?: 'Unspecified')
            ->map(fn ($group) => [
                'bilty_count' => $group->count(),
                'transport' => $group->sum(fn ($b) => (float) $b->transport_charges),
                'bilty' => $group->sum(fn ($b) => (float) $b->bilty_charges),
                'other' => $group->sum(fn ($b) => (float) $b->other_charges),
                'total' => $group->sum(fn ($b) => $b->total_charges),
            ]);

        $pendingBySupplier = $rows->filter(fn ($r) => $r['totals']['pending'] > 0)
            ->groupBy(fn ($r) => $r['purchase']->supplier->name ?? 'Unknown Supplier')
            ->map(fn ($group) => [
                'purchases' => $group->count(),
                'pending' => $group->sum(fn ($r) => $r['totals']['pending']),
                'in_transit' => $group->sum(fn ($r) => $r['totals']['in_transit']),
            ]);

        $summary = [
            'in_transit' => $purchases->where('status', PurchaseTransitService::STATUS_IN_TRANSIT)->count(),
            'awaiting' => $purchases->where('status', PurchaseTransitService::STATUS_AWAITING_DISPATCH)->count(),
            'partial' => $purchases->where('status', PurchaseTransitService::STATUS_PARTIALLY_RECEIVED)->count(),
            'received' => $purchases->where('status', PurchaseTransitService::STATUS_RECEIVED)->count(),
            'pending_qty' => $rows->sum(fn ($r) => $r['totals']['pending']),
            'transport_total' => $bilties->sum(fn ($b) => $b->total_charges),
        ];

        $suppliers = Supplier::orderBy('name')->get();
        $transportCompanies = Bilty::whereNotNull('transport_company')->distinct()->orderBy('transport_company')->pluck('transport_company');

        return view('reports.purchase_transit', compact(
            'rows', 'bilties', 'receipts', 'damagedLines', 'shortLines',
            'transportByCompany', 'pendingBySupplier', 'summary', 'suppliers', 'transportCompanies'
        ));
    }

    public function purchases(Request $request)
    {
        $query = Purchase::with(['supplier', 'warehouse', 'items.product']);
        if (!$request->boolean('include_cancelled')) {
            $query->where('is_cancelled', false);
        }

        if ($request->filled('from')) {
            $query->whereDate('purchase_date', '>=', $request->from);
        }
        if ($request->filled('to')) {
            $query->whereDate('purchase_date', '<=', $request->to);
        }
        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->supplier_id);
        }
        if ($request->filled('warehouse_id')) {
            $query->where('warehouse_id', $request->warehouse_id);
        }
        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->payment_status);
        }

        $purchases = $query->latest('purchase_date')->latest('id')->get();

        $totalPurchases = $purchases->sum('total_cost');
        $totalPaid = $purchases->sum('paid_amount');
        $totalDue = $totalPurchases - $totalPaid;
        $totalItemsCount = 0;
        foreach ($purchases as $p) {
            $totalItemsCount += $p->items->sum('quantity');
        }

        $suppliers = Supplier::orderBy('name')->get();
        $warehouses = Warehouse::where('status', true)->orWhere('status', 'active')->get();

        return view('reports.purchases', compact(
            'purchases',
            'totalPurchases',
            'totalPaid',
            'totalDue',
            'totalItemsCount',
            'suppliers',
            'warehouses'
        ));
    }

    public function businessSummary(Request $request)
    {
        $from = $request->from;
        $to = $request->to;

        // 1. Sales Summary
        $salesQuery = Sale::where('is_held', false)->where('is_cancelled', false);
        if ($from) $salesQuery->whereDate('sale_date', '>=', $from);
        if ($to) $salesQuery->whereDate('sale_date', '<=', $to);
        if ($request->filled('warehouse_id')) $salesQuery->where('warehouse_id', $request->warehouse_id);

        $sales = $salesQuery->get();
        $salesCount = $sales->count();
        $totalGrossSales = $sales->sum('subtotal');
        $totalDiscount = $sales->sum('discount');
        $totalTax = $sales->sum('tax');
        $totalNetSales = $sales->sum('total');
        $totalSalesPaid = $sales->sum('paid_amount');
        $totalSalesDue = max(0, $totalNetSales - $totalSalesPaid);

        // Sales Returns
        $salesReturnsQuery = ProductReturn::where('type', 'Sale');
        if ($from) $salesReturnsQuery->whereDate('return_date', '>=', $from);
        if ($to) $salesReturnsQuery->whereDate('return_date', '<=', $to);
        $totalSalesRefund = $salesReturnsQuery->sum('refund_amount');

        // 2. Purchases Summary
        $purchasesQuery = Purchase::where('is_cancelled', false);
        if ($from) $purchasesQuery->whereDate('purchase_date', '>=', $from);
        if ($to) $purchasesQuery->whereDate('purchase_date', '<=', $to);
        if ($request->filled('warehouse_id')) $purchasesQuery->where('warehouse_id', $request->warehouse_id);

        $purchases = $purchasesQuery->get();
        $purchasesCount = $purchases->count();
        $totalPurchasesCost = $purchases->sum('total_cost');
        $totalPurchasesPaid = $purchases->sum('paid_amount');
        $totalPurchasesDue = max(0, $totalPurchasesCost - $totalPurchasesPaid);

        // Purchase Returns
        $purchaseReturnsQuery = ProductReturn::where('type', 'Purchase');
        if ($from) $purchaseReturnsQuery->whereDate('return_date', '>=', $from);
        if ($to) $purchaseReturnsQuery->whereDate('return_date', '<=', $to);
        $totalPurchaseRefund = $purchaseReturnsQuery->sum('refund_amount');

        // 3. Cost of Goods Sold (COGS) & Gross Profit
        $saleItemsQuery = SaleItem::select('sale_items.*')
            ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
            ->join('products', 'sale_items.product_id', '=', 'products.id')
            ->where('sales.is_held', false);

        if ($from) $saleItemsQuery->whereDate('sales.sale_date', '>=', $from);
        if ($to) $saleItemsQuery->whereDate('sales.sale_date', '<=', $to);
        if ($request->filled('warehouse_id')) $saleItemsQuery->where('sales.warehouse_id', $request->warehouse_id);

        $saleItems = $saleItemsQuery->with('product')->get();
        $totalCOGS = 0;
        foreach ($saleItems as $item) {
            $totalCOGS += ((float)$item->quantity * (float)($item->product->purchase_price ?? 0));
        }

        $grossProfit = ($totalNetSales - $totalSalesRefund) - $totalCOGS;
        $grossProfitMargin = $totalNetSales > 0 ? ($grossProfit / $totalNetSales) * 100 : 0;

        // 4. Operating Expenses
        $expensesQuery = Expense::query();
        if ($from) $expensesQuery->whereDate('expense_date', '>=', $from);
        if ($to) $expensesQuery->whereDate('expense_date', '<=', $to);
        $expenses = $expensesQuery->get();
        $totalExpenses = $expenses->sum('amount');
        $expensesByCategory = $expenses->groupBy('category')->map->sum('amount');

        // Net Profit
        $netProfit = $grossProfit - $totalExpenses;
        $netProfitMargin = $totalNetSales > 0 ? ($netProfit / $totalNetSales) * 100 : 0;

        // 5. Balance Sheet & Liquidity Position (Live)
        $accounts = Account::where('is_active', true)->get();
        $totalLiquidCash = $accounts->sum('current_balance');
        $totalReceivables = Customer::sum('balance'); // customers owe us
        $totalPayables = Supplier::sum('balance');    // we owe suppliers

        // 6. Current Inventory Valuation (Live)
        $allProducts = Product::all();
        $totalStockUnits = $allProducts->sum('quantity');
        $totalInventoryCostValue = $allProducts->sum(fn($p) => (float)$p->quantity * (float)$p->purchase_price);
        $totalInventoryRetailValue = $allProducts->sum(fn($p) => (float)$p->quantity * (float)$p->selling_price);

        // 7. Finance Recoveries & Disbursements in Period
        $periodRecoveries = FinanceTransaction::where('type', 'payment_in')
            ->when($from, fn($q) => $q->whereDate('payment_date', '>=', $from))
            ->when($to, fn($q) => $q->whereDate('payment_date', '<=', $to))
            ->sum('amount');

        $periodDisbursements = FinanceTransaction::where('type', 'payment_out')
            ->when($from, fn($q) => $q->whereDate('payment_date', '>=', $from))
            ->when($to, fn($q) => $q->whereDate('payment_date', '<=', $to))
            ->sum('amount');

        $warehouses = Warehouse::where('status', true)->orWhere('status', 'active')->get();

        return view('reports.business_summary', compact(
            'from', 'to', 'warehouses',
            'salesCount', 'totalGrossSales', 'totalDiscount', 'totalTax', 'totalNetSales', 'totalSalesPaid', 'totalSalesDue', 'totalSalesRefund',
            'purchasesCount', 'totalPurchasesCost', 'totalPurchasesPaid', 'totalPurchasesDue', 'totalPurchaseRefund',
            'totalCOGS', 'grossProfit', 'grossProfitMargin',
            'totalExpenses', 'expensesByCategory', 'netProfit', 'netProfitMargin',
            'accounts', 'totalLiquidCash', 'totalReceivables', 'totalPayables',
            'totalStockUnits', 'totalInventoryCostValue', 'totalInventoryRetailValue',
            'periodRecoveries', 'periodDisbursements'
        ));
    }

    public function cashbook(Request $request)
    {
        $from = $request->from ?: now()->toDateString();
        $to = $request->to ?: now()->toDateString();
        $accountId = $request->account_id;

        $accounts = Account::where('is_active', true)->get();
        $selectedAccount = $accountId ? Account::find($accountId) : null;

        // Breakdown Cards metrics for this period:
        // 1. Sales Cash In (Paid Amount)
        $salesQuery = Sale::where('is_held', false)
            ->whereDate('sale_date', '>=', $from)
            ->whereDate('sale_date', '<=', $to);
        $totalSalesCash = (float) (clone $salesQuery)->sum('paid_amount');
        $totalSalesCount = (clone $salesQuery)->count();

        // 2. Purchases Cash Paid
        $purchasesQuery = Purchase::whereDate('purchase_date', '>=', $from)
            ->whereDate('purchase_date', '<=', $to);
        $totalPurchasesCash = (float) (clone $purchasesQuery)->sum('paid_amount');
        $totalPurchasesCount = (clone $purchasesQuery)->count();

        // 3. Operating Expenses
        $expensesQuery = Expense::whereDate('expense_date', '>=', $from)
            ->whereDate('expense_date', '<=', $to);
        $totalExpenses = (float) (clone $expensesQuery)->sum('amount');
        $totalExpensesCount = (clone $expensesQuery)->count();

        // 4. Payment In (Customer Recovery / Direct Income)
        $paymentInQuery = FinanceTransaction::where('type', 'payment_in')
            ->whereDate('payment_date', '>=', $from)
            ->whereDate('payment_date', '<=', $to);
        if ($selectedAccount) {
            $paymentInQuery->where('account_id', $selectedAccount->id);
        }
        $totalPaymentIn = (float) (clone $paymentInQuery)->sum('amount');
        $totalPaymentInCount = (clone $paymentInQuery)->count();

        // 5. Payment Out (Supplier Payment / Direct Payment)
        $paymentOutQuery = FinanceTransaction::where('type', 'payment_out')
            ->whereDate('payment_date', '>=', $from)
            ->whereDate('payment_date', '<=', $to);
        if ($selectedAccount) {
            $paymentOutQuery->where('account_id', $selectedAccount->id);
        }
        $totalPaymentOut = (float) (clone $paymentOutQuery)->sum('amount');
        $totalPaymentOutCount = (clone $paymentOutQuery)->count();

        // Calculate Opening Balance prior to $from
        $openingBalance = 0;
        if ($selectedAccount) {
            $openingBalance = (float) $selectedAccount->opening_balance;
            $priorIn = FinanceTransaction::where(function($q) use ($selectedAccount) {
                $q->where('account_id', $selectedAccount->id)->where('type', 'payment_in');
            })->orWhere(function($q) use ($selectedAccount) {
                $q->where('to_account_id', $selectedAccount->id)->where('type', 'transfer');
            })->whereDate('payment_date', '<', $from)->sum('amount');

            $priorOut = FinanceTransaction::where(function($q) use ($selectedAccount) {
                $q->where('account_id', $selectedAccount->id)->whereIn('type', ['payment_out', 'transfer']);
            })->whereDate('payment_date', '<', $from)->sum('amount');

            // For primary cash account, also include prior cash sales, purchases, expenses
            if ($selectedAccount->id == 1 || str_contains(strtolower($selectedAccount->name), 'cash')) {
                $priorSales = Sale::where('is_held', false)->whereDate('sale_date', '<', $from)->sum('paid_amount');
                $priorPurchases = Purchase::whereDate('purchase_date', '<', $from)->sum('paid_amount');
                $priorExp = Expense::whereDate('expense_date', '<', $from)->sum('amount');
                $openingBalance += ($priorSales - $priorPurchases - $priorExp);
            }

            $openingBalance += ($priorIn - $priorOut);
        } else {
            $openingBalance = (float) Account::sum('opening_balance');
            $priorIn = FinanceTransaction::where('type', 'payment_in')->whereDate('payment_date', '<', $from)->sum('amount');
            $priorOut = FinanceTransaction::where('type', 'payment_out')->whereDate('payment_date', '<', $from)->sum('amount');
            $priorSales = Sale::where('is_held', false)->whereDate('sale_date', '<', $from)->sum('paid_amount');
            $priorPurchases = Purchase::whereDate('purchase_date', '<', $from)->sum('paid_amount');
            $priorExp = Expense::whereDate('expense_date', '<', $from)->sum('amount');

            $openingBalance += ($priorIn + $priorSales) - ($priorOut + $priorPurchases + $priorExp);
        }

        // Fetch and merge all transactions for the register
        $entries = collect();

        // 1. Finance Transactions
        $financeQuery = FinanceTransaction::with(['account', 'toAccount', 'customer', 'supplier', 'user'])
            ->whereDate('payment_date', '>=', $from)
            ->whereDate('payment_date', '<=', $to);

        if ($selectedAccount) {
            $financeQuery->where(function($q) use ($selectedAccount) {
                $q->where('account_id', $selectedAccount->id)
                  ->orWhere('to_account_id', $selectedAccount->id);
            });
        }

        foreach ($financeQuery->get() as $tx) {
            $isCredit = false;
            $isDebit = false;
            $amt = (float)$tx->amount;

            if ($tx->type === 'payment_in') {
                $isCredit = true;
                $desc = 'Recovery: ' . ($tx->customer->name ?? 'Customer');
                if ($tx->category === 'direct_income') {
                    $desc = 'Income: ' . ($tx->notes ?: 'Direct Inflow');
                }
            } elseif ($tx->type === 'payment_out') {
                $isDebit = true;
                $desc = 'Payment: ' . ($tx->supplier->name ?? 'Supplier');
                if ($tx->category === 'direct_expense') {
                    $desc = 'Payment: ' . ($tx->notes ?: 'Direct Outflow');
                }
            } elseif ($tx->type === 'transfer') {
                if ($selectedAccount) {
                    if ($tx->to_account_id == $selectedAccount->id) {
                        $isCredit = true;
                        $desc = 'Transfer from ' . ($tx->account->name ?? 'Account');
                    } else {
                        $isDebit = true;
                        $desc = 'Transfer to ' . ($tx->toAccount->name ?? 'Account');
                    }
                } else {
                    $desc = 'Transfer: ' . ($tx->account->name ?? 'From') . ' -> ' . ($tx->toAccount->name ?? 'To');
                }
            }

            $entries->push([
                'date' => $tx->payment_date->format('Y-m-d'),
                'time' => $tx->created_at->format('H:i'),
                'sort_key' => $tx->payment_date->format('Y-m-d') . ' ' . $tx->created_at->format('H:i:s'),
                'voucher' => $tx->voucher_number,
                'url' => route('admin.finance.voucher', $tx->id),
                'badge' => $tx->type === 'payment_in' ? 'Payment In' : ($tx->type === 'payment_out' ? 'Payment Out' : 'Transfer'),
                'badge_color' => $tx->type === 'payment_in' ? 'success' : ($tx->type === 'payment_out' ? 'danger' : 'info'),
                'party' => $desc,
                'account' => $tx->account->name ?? 'Cash',
                'method' => $tx->payment_method,
                'ref' => $tx->reference_number,
                'credit' => $isCredit ? $amt : 0,
                'debit' => $isDebit ? $amt : 0,
            ]);
        }

        // 2. Sales (Paid Cash)
        if (!$selectedAccount || $selectedAccount->id == 1 || str_contains(strtolower($selectedAccount->name), 'cash')) {
            $sales = Sale::with('customer')
                ->where('is_held', false)
                ->where('paid_amount', '>', 0)
                ->whereDate('sale_date', '>=', $from)
                ->whereDate('sale_date', '<=', $to)
                ->get();

            foreach ($sales as $sale) {
                $entries->push([
                    'date' => \Carbon\Carbon::parse($sale->sale_date)->format('Y-m-d'),
                    'time' => $sale->created_at ? $sale->created_at->format('H:i') : '12:00',
                    'sort_key' => \Carbon\Carbon::parse($sale->sale_date)->format('Y-m-d') . ' ' . ($sale->created_at ? $sale->created_at->format('H:i:s') : '12:00:00'),
                    'voucher' => $sale->invoice_number,
                    'url' => route('admin.sales.invoice', $sale->id),
                    'badge' => 'Sale',
                    'badge_color' => 'primary',
                    'party' => 'Sale to ' . ($sale->customer->name ?? 'Walk-in Customer'),
                    'account' => 'Cash Counter',
                    'method' => $sale->payment_method ?: 'Cash',
                    'ref' => $sale->invoice_number,
                    'credit' => (float)$sale->paid_amount,
                    'debit' => 0,
                ]);
            }

            // 3. Purchases (Paid Cash)
            $purchases = Purchase::with('supplier')
                ->where('paid_amount', '>', 0)
                ->whereDate('purchase_date', '>=', $from)
                ->whereDate('purchase_date', '<=', $to)
                ->get();

            foreach ($purchases as $pur) {
                $entries->push([
                    'date' => \Carbon\Carbon::parse($pur->purchase_date)->format('Y-m-d'),
                    'time' => $pur->created_at ? $pur->created_at->format('H:i') : '12:00',
                    'sort_key' => \Carbon\Carbon::parse($pur->purchase_date)->format('Y-m-d') . ' ' . ($pur->created_at ? $pur->created_at->format('H:i:s') : '12:00:00'),
                    'voucher' => $pur->purchase_number,
                    'url' => route('admin.purchases.show', $pur->id),
                    'badge' => 'Purchase',
                    'badge_color' => 'dark',
                    'party' => 'Purchase from ' . ($pur->supplier->name ?? 'Supplier'),
                    'account' => 'Cash Counter',
                    'method' => 'Cash',
                    'ref' => $pur->purchase_number,
                    'credit' => 0,
                    'debit' => (float)$pur->paid_amount,
                ]);
            }

            // 4. Operating Expenses
            $expenses = Expense::whereDate('expense_date', '>=', $from)
                ->whereDate('expense_date', '<=', $to)
                ->get();

            foreach ($expenses as $exp) {
                $entries->push([
                    'date' => \Carbon\Carbon::parse($exp->expense_date)->format('Y-m-d'),
                    'time' => $exp->created_at ? $exp->created_at->format('H:i') : '12:00',
                    'sort_key' => \Carbon\Carbon::parse($exp->expense_date)->format('Y-m-d') . ' ' . ($exp->created_at ? $exp->created_at->format('H:i:s') : '12:00:00'),
                    'voucher' => 'EXP-' . str_pad($exp->id, 5, '0', STR_PAD_LEFT),
                    'url' => route('admin.expenses.index'),
                    'badge' => 'Expense',
                    'badge_color' => 'warning',
                    'party' => $exp->category . ($exp->description ? ': ' . $exp->description : ''),
                    'account' => 'Cash Counter',
                    'method' => 'Cash',
                    'ref' => 'EXP#' . $exp->id,
                    'credit' => 0,
                    'debit' => (float)$exp->amount,
                ]);
            }
        }

        // Sort entries by date & time
        $sortedEntries = $entries->sortBy('sort_key')->values();

        $runningBalance = $openingBalance;
        $totalIn = 0;
        $totalOut = 0;

        $cashbookEntries = $sortedEntries->map(function($entry) use (&$runningBalance, &$totalIn, &$totalOut) {
            $totalIn += $entry['credit'];
            $totalOut += $entry['debit'];
            $runningBalance += ($entry['credit'] - $entry['debit']);
            $entry['balance'] = $runningBalance;
            return $entry;
        });

        $closingBalance = $runningBalance;

        return view('reports.cashbook', compact(
            'from', 'to', 'accounts', 'selectedAccount',
            'openingBalance', 'totalIn', 'totalOut', 'closingBalance',
            'totalSalesCash', 'totalSalesCount',
            'totalPurchasesCash', 'totalPurchasesCount',
            'totalExpenses', 'totalExpensesCount',
            'totalPaymentIn', 'totalPaymentInCount',
            'totalPaymentOut', 'totalPaymentOutCount',
            'cashbookEntries'
        ));
    }

    public function customerLedger(Request $request)
    {
        $customers = Customer::orderBy('name')->get();
        $selectedCustomer = null;
        $ledgerEntries = collect();
        $summary = [
            'opening_balance' => 0,
            'total_debit' => 0,
            'total_credit' => 0,
            'total_returns' => 0,
            'closing_balance' => 0,
            'current_customer_balance' => 0
        ];

        if ($request->filled('customer_id')) {
            $selectedCustomer = Customer::findOrFail($request->customer_id);
            $from = $request->from;
            $to = $request->to;

            // Fetch sales for this customer
            $sales = Sale::where('customer_id', $selectedCustomer->id)
                ->where('is_held', false)
                ->when($from, fn($q) => $q->whereDate('sale_date', '>=', $from))
                ->when($to, fn($q) => $q->whereDate('sale_date', '<=', $to))
                ->orderBy('sale_date')
                ->get();

            // Fetch recovery payments for this customer
            $payments = Payment::where('paymentable_type', Customer::class)
                ->where('paymentable_id', $selectedCustomer->id)
                ->when($from, fn($q) => $q->whereDate('payment_date', '>=', $from))
                ->when($to, fn($q) => $q->whereDate('payment_date', '<=', $to))
                ->orderBy('payment_date')
                ->get();

            // Fetch sales returns for this customer
            $salesReturns = ProductReturn::where('type', 'Sale')
                ->whereIn('reference_id', Sale::where('customer_id', $selectedCustomer->id)->pluck('id'))
                ->when($from, fn($q) => $q->whereDate('return_date', '>=', $from))
                ->when($to, fn($q) => $q->whereDate('return_date', '<=', $to))
                ->with('product')
                ->get();

            // Calculate Opening Balance prior to $from if $from is specified
            $openingBalance = 0;
            if ($from) {
                $priorSalesDue = Sale::where('customer_id', $selectedCustomer->id)
                    ->where('is_held', false)
                    ->whereDate('sale_date', '<', $from)
                    ->sum(DB::raw('total - paid_amount'));

                $priorPayments = Payment::where('paymentable_type', Customer::class)
                    ->where('paymentable_id', $selectedCustomer->id)
                    ->whereDate('payment_date', '<', $from)
                    ->sum('amount');

                $priorReturns = ProductReturn::where('type', 'Sale')
                    ->whereIn('reference_id', Sale::where('customer_id', $selectedCustomer->id)->pluck('id'))
                    ->whereDate('return_date', '<', $from)
                    ->sum('refund_amount');

                $openingBalance = (float) ($priorSalesDue - $priorPayments - $priorReturns);
            }

            // Map entries
            $entries = collect();

            foreach ($sales as $sale) {
                $entries->push([
                    'date' => $sale->sale_date,
                    'created_at' => $sale->created_at,
                    'type' => 'Invoice',
                    'ref' => $sale->invoice_number,
                    'url' => route('admin.sales.show', $sale),
                    'description' => 'Sale Invoice #' . $sale->invoice_number . ($sale->payment_status != 'Paid' ? ' (' . $sale->payment_status . ')' : ''),
                    'debit' => (float) $sale->total,
                    'credit' => (float) $sale->paid_amount,
                    'payment_method' => $sale->payment_method,
                ]);
            }

            foreach ($payments as $payment) {
                $entries->push([
                    'date' => $payment->payment_date,
                    'created_at' => $payment->created_at,
                    'type' => 'Recovery Payment',
                    'ref' => 'PAY-' . str_pad($payment->id, 5, '0', STR_PAD_LEFT),
                    'url' => null,
                    'description' => 'Customer Recovery Received' . ($payment->notes ? ' - ' . $payment->notes : ''),
                    'debit' => 0.00,
                    'credit' => (float) $payment->amount,
                    'payment_method' => $payment->payment_method,
                ]);
            }

            foreach ($salesReturns as $ret) {
                $entries->push([
                    'date' => $ret->return_date,
                    'created_at' => $ret->created_at,
                    'type' => 'Sales Return',
                    'ref' => 'RET-' . str_pad($ret->id, 5, '0', STR_PAD_LEFT),
                    'url' => null,
                    'description' => 'Sales Return (' . ($ret->product->name ?? 'Product') . ' x ' . $ret->quantity . ')' . ($ret->reason ? ' - ' . $ret->reason : ''),
                    'debit' => 0.00,
                    'credit' => (float) $ret->refund_amount,
                    'payment_method' => 'Refund',
                ]);
            }

            // Sort chronologically
            $sortedEntries = $entries->sortBy(function($item) {
                return $item['date'] . ' ' . $item['created_at'];
            })->values();

            // Calculate running balance
            $runningBalance = $openingBalance;
            $totalDebit = 0;
            $totalCredit = 0;

            $ledgerEntries = $sortedEntries->map(function($entry) use (&$runningBalance, &$totalDebit, &$totalCredit) {
                $totalDebit += $entry['debit'];
                $totalCredit += $entry['credit'];
                $runningBalance += ($entry['debit'] - $entry['credit']);
                $entry['balance'] = $runningBalance;
                return $entry;
            });

            $summary = [
                'opening_balance' => $openingBalance,
                'total_debit' => $totalDebit,
                'total_credit' => $totalCredit,
                'total_returns' => $salesReturns->sum('refund_amount'),
                'closing_balance' => $runningBalance,
                'current_customer_balance' => $selectedCustomer->balance,
            ];

            return view('reports.customer_ledger', compact('customers', 'selectedCustomer', 'ledgerEntries', 'summary'));
        }

        // Summary list of all customers
        $customersList = Customer::withCount('sales')
            ->withSum('sales', 'total')
            ->withSum('sales', 'paid_amount')
            ->orderByDesc('balance')
            ->get();

        return view('reports.customer_ledger_summary', compact('customers', 'customersList'));
    }

    public function vendorLedger(Request $request)
    {
        $suppliers = Supplier::orderBy('name')->get();
        $selectedSupplier = null;
        $ledgerEntries = collect();
        $summary = [
            'opening_balance' => 0,
            'total_debit' => 0,
            'total_credit' => 0,
            'total_returns' => 0,
            'closing_balance' => 0,
            'current_supplier_balance' => 0
        ];

        if ($request->filled('supplier_id')) {
            $selectedSupplier = Supplier::findOrFail($request->supplier_id);
            $from = $request->from;
            $to = $request->to;

            // Purchases
            $purchases = Purchase::where('supplier_id', $selectedSupplier->id)
                ->when($from, fn($q) => $q->whereDate('purchase_date', '>=', $from))
                ->when($to, fn($q) => $q->whereDate('purchase_date', '<=', $to))
                ->orderBy('purchase_date')
                ->get();

            // Payments made to supplier
            $payments = Payment::where('paymentable_type', Supplier::class)
                ->where('paymentable_id', $selectedSupplier->id)
                ->when($from, fn($q) => $q->whereDate('payment_date', '>=', $from))
                ->when($to, fn($q) => $q->whereDate('payment_date', '<=', $to))
                ->orderBy('payment_date')
                ->get();

            // Purchase returns
            $purchaseReturns = ProductReturn::where('type', 'Purchase')
                ->whereIn('reference_id', Purchase::where('supplier_id', $selectedSupplier->id)->pluck('id'))
                ->when($from, fn($q) => $q->whereDate('return_date', '>=', $from))
                ->when($to, fn($q) => $q->whereDate('return_date', '<=', $to))
                ->with('product')
                ->get();

            // Opening balance calculation
            $openingBalance = 0;
            if ($from) {
                $priorPurchasesDue = Purchase::where('supplier_id', $selectedSupplier->id)
                    ->whereDate('purchase_date', '<', $from)
                    ->sum(DB::raw('total_cost - paid_amount'));

                $priorPayments = Payment::where('paymentable_type', Supplier::class)
                    ->where('paymentable_id', $selectedSupplier->id)
                    ->whereDate('payment_date', '<', $from)
                    ->sum('amount');

                $priorReturns = ProductReturn::where('type', 'Purchase')
                    ->whereIn('reference_id', Purchase::where('supplier_id', $selectedSupplier->id)->pluck('id'))
                    ->whereDate('return_date', '<', $from)
                    ->sum('refund_amount');

                $openingBalance = (float) ($priorPurchasesDue - $priorPayments - $priorReturns);
            }

            $entries = collect();

            foreach ($purchases as $purchase) {
                $entries->push([
                    'date' => $purchase->purchase_date,
                    'created_at' => $purchase->created_at,
                    'type' => 'Purchase Bill',
                    'ref' => $purchase->purchase_number,
                    'url' => route('admin.purchases.show', $purchase),
                    'description' => 'Purchase Bill #' . $purchase->purchase_number . ' (' . $purchase->payment_status . ')',
                    'credit' => (float) $purchase->total_cost, // Increases payable
                    'debit' => (float) $purchase->paid_amount,  // Paid initially
                    'payment_method' => 'Purchase',
                ]);
            }

            foreach ($payments as $payment) {
                $entries->push([
                    'date' => $payment->payment_date,
                    'created_at' => $payment->created_at,
                    'type' => 'Supplier Payment',
                    'ref' => 'PAY-' . str_pad($payment->id, 5, '0', STR_PAD_LEFT),
                    'url' => null,
                    'description' => 'Payment to Supplier (' . $payment->payment_method . ')' . ($payment->notes ? ' - ' . $payment->notes : ''),
                    'credit' => 0.00,
                    'debit' => (float) $payment->amount, // Reduces payable
                    'payment_method' => $payment->payment_method,
                ]);
            }

            foreach ($purchaseReturns as $ret) {
                $entries->push([
                    'date' => $ret->return_date,
                    'created_at' => $ret->created_at,
                    'type' => 'Purchase Return',
                    'ref' => 'RET-' . str_pad($ret->id, 5, '0', STR_PAD_LEFT),
                    'url' => null,
                    'description' => 'Purchase Return Refund (' . ($ret->product->name ?? 'Product') . ' x ' . $ret->quantity . ')' . ($ret->reason ? ' - ' . $ret->reason : ''),
                    'credit' => 0.00,
                    'debit' => (float) $ret->refund_amount,
                    'payment_method' => 'Refund',
                ]);
            }

            $sortedEntries = $entries->sortBy(function($item) {
                return $item['date'] . ' ' . $item['created_at'];
            })->values();

            $runningBalance = $openingBalance;
            $totalDebit = 0;
            $totalCredit = 0;

            $ledgerEntries = $sortedEntries->map(function($entry) use (&$runningBalance, &$totalDebit, &$totalCredit) {
                $totalDebit += $entry['debit'];
                $totalCredit += $entry['credit'];
                $runningBalance += ($entry['credit'] - $entry['debit']);
                $entry['balance'] = $runningBalance;
                return $entry;
            });

            $summary = [
                'opening_balance' => $openingBalance,
                'total_debit' => $totalDebit,
                'total_credit' => $totalCredit,
                'total_returns' => $purchaseReturns->sum('refund_amount'),
                'closing_balance' => $runningBalance,
                'current_supplier_balance' => $selectedSupplier->balance,
            ];

            return view('reports.vendor_ledger', compact('suppliers', 'selectedSupplier', 'ledgerEntries', 'summary'));
        }

        // Summary list of all suppliers
        $suppliersList = Supplier::withCount('purchases')
            ->withSum('purchases', 'total_cost')
            ->withSum('purchases', 'paid_amount')
            ->orderByDesc('balance')
            ->get();

        return view('reports.vendor_ledger_summary', compact('suppliers', 'suppliersList'));
    }
}
