<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Setting;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

class BusinessContextService
{
    protected string $symbol;

    protected AiPermissionService $permissions;

    public function __construct(?AiPermissionService $permissions = null)
    {
        $this->symbol = (string) Setting::getValue('currency_symbol', 'Rs.');
        $this->permissions = $permissions ?? app(AiPermissionService::class);
    }

    /**
     * Build a compact text snapshot of live shop data for the AI assistant,
     * strictly filtered to what the given user is permitted to view.
     */
    public function snapshot(string $question = '', ?User $user = null): string
    {
        try {
            return $this->buildSnapshot($question, $user ?? auth()->user());
        } catch (\Throwable $e) {
            Log::error('Business context snapshot failed: ' . $e->getMessage());

            return 'LIVE DATA: unavailable right now (database query failed).';
        }
    }

    protected function buildSnapshot(string $question, ?User $user = null): string
    {
        $today      = Carbon::today();
        $yesterday  = Carbon::yesterday();
        $monthStart = $today->copy()->startOfMonth();

        $canRead = fn (string $scope): bool => $this->permissions->canReadForUser($user, $scope);

        $lines = [];
        $lines[] = 'LIVE DATA SNAPSHOT from the shop database (' . now()->format('d M Y, h:i A') . '). Currency: ' . $this->symbol;

        // ---- Sales ----
        if ($canRead('sales')) {
            $todayRow = $this->salesQuery()->whereDate('sale_date', $today)
                ->selectRaw('COUNT(*) as cnt, COALESCE(SUM(total),0) as total, COALESCE(SUM(paid_amount),0) as paid')
                ->first();

            $yRow = $this->salesQuery()->whereDate('sale_date', $yesterday)
                ->selectRaw('COUNT(*) as cnt, COALESCE(SUM(total),0) as total')
                ->first();

            $monthRow = $this->salesQuery()->whereDate('sale_date', '>=', $monthStart)
                ->selectRaw('COUNT(*) as cnt, COALESCE(SUM(total),0) as total, COALESCE(SUM(paid_amount),0) as paid')
                ->first();

            $lines[] = sprintf(
                'SALES TODAY: %d invoice(s), total %s%.2f, received %s%.2f, credit(udhaar) %s%.2f',
                (int) $todayRow->cnt,
                $this->symbol,
                (float) $todayRow->total,
                $this->symbol,
                (float) $todayRow->paid,
                $this->symbol,
                (float) $todayRow->total - (float) $todayRow->paid
            );
            $lines[] = sprintf('SALES YESTERDAY: %d invoice(s), total %s%.2f', (int) $yRow->cnt, $this->symbol, (float) $yRow->total);
            $lines[] = sprintf(
                'SALES THIS MONTH (%s to %s): %d invoice(s), total %s%.2f, received %s%.2f',
                $monthStart->format('d M'),
                $today->format('d M Y'),
                (int) $monthRow->cnt,
                $this->symbol,
                (float) $monthRow->total,
                $this->symbol,
                (float) $monthRow->paid
            );

            // ---- Top selling products today ----
            $top = SaleItem::query()
                ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
                ->join('products', 'products.id', '=', 'sale_items.product_id')
                ->whereDate('sales.sale_date', $today)
                ->where('sales.is_cancelled', false)
                ->where('sales.is_held', false)
                ->groupBy('products.name')
                ->selectRaw('products.name as name, SUM(sale_items.quantity) as qty, SUM(sale_items.total) as amount')
                ->orderByDesc('amount')
                ->take(5)
                ->get();

            $lines[] = $top->isEmpty()
                ? 'TOP PRODUCTS TODAY: no items sold yet.'
                : 'TOP PRODUCTS TODAY: ' . $top->map(fn ($p) => $p->name . ' (' . (float) $p->qty . ' qty, ' . $this->symbol . number_format((float) $p->amount, 2) . ')')->implode('; ');
        }

        // ---- Purchases & expenses ----
        if ($canRead('purchases')) {
            $purchaseToday = Purchase::where('is_cancelled', false)->whereDate('purchase_date', $today)->sum('total_cost');
            $purchaseMonth = Purchase::where('is_cancelled', false)->whereDate('purchase_date', '>=', $monthStart)->sum('total_cost');
            $lines[] = sprintf('PURCHASES: today %s%.2f, this month %s%.2f', $this->symbol, (float) $purchaseToday, $this->symbol, (float) $purchaseMonth);
        }

        if ($canRead('expenses')) {
            $expenseToday = Expense::whereDate('expense_date', $today)->sum('amount');
            $expenseMonth = Expense::whereDate('expense_date', '>=', $monthStart)->sum('amount');
            $lines[] = sprintf('EXPENSES: today %s%.2f, this month %s%.2f', $this->symbol, (float) $expenseToday, $this->symbol, (float) $expenseMonth);
        }

        // ---- Receivables / payables ----
        if ($canRead('customers')) {
            $recvTotal = (float) Customer::where('balance', '>', 0)->sum('balance');
            $recvCount = (int) Customer::where('balance', '>', 0)->count();
            $customers = Customer::where('balance', '>', 0)->orderByDesc('balance')->take(10)->get();

            $lines[] = sprintf('CUSTOMER UDHAAR (receivable): total %s%.2f from %d customer(s)', $this->symbol, $recvTotal, $recvCount);
            if ($customers->isNotEmpty()) {
                $lines[] = 'TOP CUSTOMER DUES: ' . $customers
                    ->map(fn ($c) => $c->name . ' = ' . $this->symbol . number_format((float) $c->balance, 2))
                    ->implode('; ');
            }
        }

        if ($canRead('suppliers')) {
            $payTotal = (float) Supplier::where('balance', '>', 0)->sum('balance');
            $payCount = (int) Supplier::where('balance', '>', 0)->count();
            $suppliers = Supplier::where('balance', '>', 0)->orderByDesc('balance')->take(10)->get();

            $lines[] = sprintf('VENDOR PAYABLE (dena hai): total %s%.2f to %d vendor(s)', $this->symbol, $payTotal, $payCount);
            if ($suppliers->isNotEmpty()) {
                $lines[] = 'TOP VENDOR BALANCES: ' . $suppliers
                    ->map(fn ($s) => $s->name . ' = ' . $this->symbol . number_format((float) $s->balance, 2))
                    ->implode('; ');
            }
        }

        // ---- Accounts (cash / bank) ----
        if ($canRead('accounts')) {
            $accounts = Account::orderBy('name')->take(10)->get(['name', 'current_balance']);
            if ($accounts->isNotEmpty()) {
                $lines[] = 'ACCOUNT BALANCES: ' . $accounts
                    ->map(fn ($a) => $a->name . ' = ' . $this->symbol . number_format((float) $a->current_balance, 2))
                    ->implode('; ');
                $lines[] = 'TOTAL CASH+BANK: ' . $this->symbol . number_format((float) $accounts->sum(fn ($a) => (float) $a->current_balance), 2);
            }
        }

        // ---- Stock ----
        if ($canRead('stock')) {
            $lowStock = Product::whereColumn('quantity', '<=', 'min_stock_alert')
                ->orderBy('quantity')
                ->take(8)
                ->get(['name', 'quantity', 'unit', 'min_stock_alert']);

            $lines[] = 'OUT OF STOCK: ' . Product::where('quantity', '<=', 0)->count() . ' product(s); LOW STOCK: '
                . Product::where('quantity', '>', 0)->whereColumn('quantity', '<=', 'min_stock_alert')->count() . ' product(s)';

            if ($lowStock->isNotEmpty()) {
                $lines[] = 'LOW STOCK ITEMS: ' . $lowStock
                    ->map(fn ($p) => $p->name . ' (' . (float) $p->quantity . ' ' . ($p->unit ?: 'pc') . ', alert at ' . (float) $p->min_stock_alert . ')')
                    ->implode('; ');
            }
        }

        // ---- Mentioned customer / vendor details (ledger style) ----
        if (trim($question) !== '') {
            if ($canRead('customers')) {
                $mentionedCustomers = Customer::whereRaw('? LIKE CONCAT("%", name, "%")', [$question])->take(5)->get();

                foreach ($mentionedCustomers as $c) {
                    $agg = Sale::where('customer_id', $c->id)
                        ->where('is_cancelled', false)
                        ->where('is_held', false)
                        ->selectRaw('COUNT(*) as cnt, COALESCE(SUM(total),0) as total, COALESCE(SUM(paid_amount),0) as paid')
                        ->first();

                    $lastSale = Sale::where('customer_id', $c->id)->where('is_cancelled', false)->orderByDesc('sale_date')->first();

                    $lines[] = sprintf(
                        'CUSTOMER "%s": current balance %s%.2f, total purchases %s%.2f, received %s%.2f, invoices %d, last sale %s',
                        $c->name,
                        $this->symbol,
                        (float) $c->balance,
                        $this->symbol,
                        (float) $agg->total,
                        $this->symbol,
                        (float) $agg->paid,
                        (int) $agg->cnt,
                        $lastSale && $lastSale->sale_date ? Carbon::parse($lastSale->sale_date)->format('d M Y') : 'none'
                    );
                }
            }

            if ($canRead('suppliers')) {
                $mentionedSuppliers = Supplier::whereRaw('? LIKE CONCAT("%", name, "%")', [$question])->take(5)->get();

                foreach ($mentionedSuppliers as $s) {
                    $agg = Purchase::where('supplier_id', $s->id)
                        ->where('is_cancelled', false)
                        ->selectRaw('COUNT(*) as cnt, COALESCE(SUM(total_cost),0) as total, COALESCE(SUM(paid_amount),0) as paid')
                        ->first();

                    $lastPurchase = Purchase::where('supplier_id', $s->id)->where('is_cancelled', false)->orderByDesc('purchase_date')->first();

                    $lines[] = sprintf(
                        'VENDOR "%s": current payable %s%.2f, total purchases %s%.2f, paid %s%.2f, bills %d, last purchase %s',
                        $s->name,
                        $this->symbol,
                        (float) $s->balance,
                        $this->symbol,
                        (float) $agg->total,
                        $this->symbol,
                        (float) $agg->paid,
                        (int) $agg->cnt,
                        $lastPurchase && $lastPurchase->purchase_date ? Carbon::parse($lastPurchase->purchase_date)->format('d M Y') : 'none'
                    );
                }
            }

            if ($canRead('stock')) {
                $mentionedProducts = Product::whereRaw('? LIKE CONCAT("%", name, "%")', [$question])->take(5)->get();

                foreach ($mentionedProducts as $p) {
                    $costPart = $canRead('product_cost')
                        ? sprintf(', purchase price %s%.2f', $this->symbol, $p->lastPurchaseCostPerUnit())
                        : '';

                    $lines[] = sprintf(
                        'PRODUCT "%s": stock %s %s, selling price %s%.2f%s',
                        $p->name,
                        (float) $p->quantity,
                        $p->unit ?: 'pc',
                        $this->symbol,
                        (float) $p->selling_price,
                        $costPart
                    );
                }
            }
        }

        return implode("\n", $lines);
    }

    protected function salesQuery()
    {
        return Sale::query()->where('is_held', false)->where('is_cancelled', false);
    }
}
