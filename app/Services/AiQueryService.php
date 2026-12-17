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
use Illuminate\Support\Facades\DB;

/**
 * Live read-only analytics & query tools + proactive daily insights for the AI assistant.
 */
class AiQueryService
{
    protected string $symbol;

    protected AiPermissionService $permissions;

    public function __construct(?AiPermissionService $permissions = null)
    {
        $this->symbol      = (string) Setting::getValue('currency_symbol', 'Rs.');
        $this->permissions = $permissions ?? app(AiPermissionService::class);
    }

    /**
     * Proactive daily alerts & quick stats shown when opening the AI panel,
     * strictly limited to the given user's permitted modules.
     */
    public function dailyInsights(?User $user = null): array
    {
        $user   = $user ?? auth()->user();
        $today  = Carbon::today();
        $alerts = [];

        if (! $user) {
            return [];
        }

        try {
            if ($this->permissions->canReadForUser($user, 'sales')) {
                $todaySales = Sale::where('is_cancelled', false)
                    ->where('is_held', false)
                    ->whereDate('sale_date', $today)
                    ->selectRaw('COUNT(*) as cnt, COALESCE(SUM(total), 0) as total')
                    ->first();

                $alerts[] = [
                    'tone'   => 'info',
                    'icon'   => 'bi-graph-up-arrow',
                    'text'   => 'Aaj ki Sale: ' . $this->symbol . number_format((float) $todaySales->total, 0) . ' (' . (int) $todaySales->cnt . ' bills)',
                    'prompt' => 'Aaj ki sale ka mukammal summary batao',
                ];
            }

            if ($this->permissions->canReadForUser($user, 'stock')) {
                $lowCount = Product::whereColumn('quantity', '<=', 'min_stock_alert')->count();
                if ($lowCount > 0) {
                    $alerts[] = [
                        'tone'   => 'warning',
                        'icon'   => 'bi-exclamation-triangle-fill',
                        'text'   => $lowCount . ' products low/out of stock hain',
                        'prompt' => 'Low stock aur out of stock items ki list batao',
                    ];
                }
            }

            if ($this->permissions->canReadForUser($user, 'customers')) {
                $dueCount = Customer::where('balance', '>', 0)->count();
                $dueSum   = (float) Customer::where('balance', '>', 0)->sum('balance');
                if ($dueCount > 0) {
                    $alerts[] = [
                        'tone'   => 'danger',
                        'icon'   => 'bi-people-fill',
                        'text'   => $dueCount . ' customers par ' . $this->symbol . number_format($dueSum, 0) . ' udhaar baqi',
                        'prompt' => 'Top pending udhaar wale customers ki list batao',
                    ];
                }
            }
        } catch (\Throwable $e) {
            // Keep widget resilient even if a table is unavailable
        }

        return $alerts;
    }

    /**
     * Read-only tool definitions passed to Groq, strictly limited to this user's permissions.
     */
    public function readTools(?User $user = null): array
    {
        $user  = $user ?? auth()->user();
        $tools = [];

        if (! $user) {
            return [];
        }

        $canSales     = $this->permissions->canReadForUser($user, 'sales');
        $canPurchases = $this->permissions->canReadForUser($user, 'purchases');
        $canExpenses  = $this->permissions->canReadForUser($user, 'expenses');
        $canCustomers = $this->permissions->canReadForUser($user, 'customers');
        $canSuppliers = $this->permissions->canReadForUser($user, 'suppliers');
        $canStock     = $this->permissions->canReadForUser($user, 'stock');

        if ($canSales || $canPurchases || $canExpenses) {
            $tools[] = [
                'type'     => 'function',
                'function' => [
                    'name'        => 'query_date_range_report',
                    'description' => 'Get exact totals for permitted modules (sales, purchases, expenses) in any custom date range.',
                    'parameters'  => [
                        'type'       => 'object',
                        'properties' => [
                            'from' => ['type' => 'string', 'description' => 'Start date YYYY-MM-DD'],
                            'to'   => ['type' => 'string', 'description' => 'End date YYYY-MM-DD'],
                        ],
                        'required' => ['from', 'to'],
                    ],
                ],
            ];
        }

        if ($canSales) {
            $tools[] = [
                'type'     => 'function',
                'function' => [
                    'name'        => 'query_top_selling_products',
                    'description' => 'Find top selling products by quantity and revenue in a given number of recent days (default 30 days).',
                    'parameters'  => [
                        'type'       => 'object',
                        'properties' => [
                            'days'  => ['type' => 'integer', 'description' => 'Number of days to look back (1-365)', 'default' => 30],
                            'limit' => ['type' => 'integer', 'description' => 'How many products to return (1-15)', 'default' => 8],
                        ],
                    ],
                ],
            ];
        }

        if ($canCustomers || $canSuppliers) {
            $partyEnum = [];
            if ($canCustomers) $partyEnum[] = 'customer';
            if ($canSuppliers) $partyEnum[] = 'supplier';

            $tools[] = [
                'type'     => 'function',
                'function' => [
                    'name'        => 'query_party_ledger',
                    'description' => 'Look up detailed balance, total bills, and paid amount for a permitted party type (' . implode('/', $partyEnum) . ').',
                    'parameters'  => [
                        'type'       => 'object',
                        'properties' => [
                            'party_type' => ['type' => 'string', 'enum' => $partyEnum],
                            'search'     => ['type' => 'string', 'description' => 'Party name or phone'],
                        ],
                        'required' => ['party_type', 'search'],
                    ],
                ],
            ];
        }

        if ($canStock) {
            $tools[] = [
                'type'     => 'function',
                'function' => [
                    'name'        => 'query_product_stock',
                    'description' => 'Search any product stock, selling price, and alert status, or list all low-stock / out-of-stock products.',
                    'parameters'  => [
                        'type'       => 'object',
                        'properties' => [
                            'search'   => ['type' => 'string', 'description' => 'Optional product name or barcode'],
                            'low_only' => ['type' => 'boolean', 'description' => 'If true, list low/out-of-stock products'],
                        ],
                    ],
                ],
            ];
        }

        return $tools;
    }

    public function isReadTool(string $name): bool
    {
        return in_array($name, [
            'query_date_range_report',
            'query_top_selling_products',
            'query_party_ledger',
            'query_product_stock',
        ], true);
    }

    /**
     * Execute a read-only query tool strictly enforcing the given user's permissions.
     */
    public function executeReadTool(string $name, array $args, ?User $user = null): string
    {
        $user = $user ?? auth()->user();
        if (! $user) {
            return 'Aapko is data ki permission nahi hai.';
        }

        return match ($name) {
            'query_date_range_report'    => $this->dateRangeReport($user, $args),
            'query_top_selling_products' => $this->topSellingProducts($user, $args),
            'query_party_ledger'         => $this->partyLedger($user, $args),
            'query_product_stock'        => $this->productStock($user, $args),
            default                      => 'Unknown query tool.',
        };
    }

    protected function dateRangeReport(User $user, array $args): string
    {
        try {
            $from = Carbon::parse($args['from'] ?? today())->startOfDay();
            $to   = Carbon::parse($args['to'] ?? today())->endOfDay();
        } catch (\Throwable $e) {
            return 'Invalid date range provided.';
        }

        $lines = ['REPORT (' . $from->format('d M Y') . ' to ' . $to->format('d M Y') . '):'];

        if ($this->permissions->canReadForUser($user, 'sales')) {
            $sales = Sale::where('is_cancelled', false)
                ->where('is_held', false)
                ->whereBetween('sale_date', [$from->toDateString(), $to->toDateString()])
                ->selectRaw('COUNT(*) as cnt, COALESCE(SUM(total),0) as total, COALESCE(SUM(paid_amount),0) as paid')
                ->first();
            $saleDue = (float) $sales->total - (float) $sales->paid;
            $lines[] = sprintf(
                '- Sales: %d bills | Total: %s%s | Received: %s%s | Credit/Due: %s%s',
                (int) $sales->cnt,
                $this->symbol,
                number_format((float) $sales->total, 2),
                $this->symbol,
                number_format((float) $sales->paid, 2),
                $this->symbol,
                number_format($saleDue, 2)
            );
        }

        if ($this->permissions->canReadForUser($user, 'purchases')) {
            $purchases = Purchase::where('is_cancelled', false)
                ->whereBetween('purchase_date', [$from->toDateString(), $to->toDateString()])
                ->selectRaw('COUNT(*) as cnt, COALESCE(SUM(total_cost),0) as total, COALESCE(SUM(paid_amount),0) as paid')
                ->first();
            $lines[] = sprintf(
                '- Purchases: %d bills | Total: %s%s | Paid: %s%s',
                (int) $purchases->cnt,
                $this->symbol,
                number_format((float) $purchases->total, 2),
                $this->symbol,
                number_format((float) $purchases->paid, 2)
            );
        }

        if ($this->permissions->canReadForUser($user, 'expenses')) {
            $expenses = Expense::whereBetween('expense_date', [$from->toDateString(), $to->toDateString()])
                ->selectRaw('COUNT(*) as cnt, COALESCE(SUM(amount),0) as total')
                ->first();
            $lines[] = sprintf(
                '- Expenses: %d entries | Total: %s%s',
                (int) $expenses->cnt,
                $this->symbol,
                number_format((float) $expenses->total, 2)
            );
        }

        if (count($lines) === 1) {
            return 'Aapke account ko is report ki permission nahi hai.';
        }

        return implode("\n", $lines);
    }

    protected function topSellingProducts(User $user, array $args): string
    {
        if (! $this->permissions->canReadForUser($user, 'sales')) {
            return 'Aapke account ko Sales reports dekhne ki permission nahi hai.';
        }

        $days  = max(1, min(365, (int) ($args['days'] ?? 30)));
        $limit = max(1, min(15, (int) ($args['limit'] ?? 8)));
        $since = Carbon::today()->subDays($days)->toDateString();

        $rows = SaleItem::query()
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->join('products', 'products.id', '=', 'sale_items.product_id')
            ->where('sales.is_cancelled', false)
            ->where('sales.is_held', false)
            ->whereDate('sales.sale_date', '>=', $since)
            ->groupBy('products.id', 'products.name', 'products.unit')
            ->selectRaw('products.name, products.unit, SUM(sale_items.quantity) as qty, SUM(sale_items.total) as rev')
            ->orderByDesc('rev')
            ->limit($limit)
            ->get();

        if ($rows->isEmpty()) {
            return "Last {$days} days me koi sales data nahi mila.";
        }

        $out = ["TOP SELLING PRODUCTS (Last {$days} days):"];
        foreach ($rows as $i => $r) {
            $out[] = sprintf(
                '%d. %s — Qty: %s %s | Revenue: %s%s',
                $i + 1,
                $r->name,
                rtrim(rtrim(number_format((float) $r->qty, 2), '0'), '.'),
                $r->unit ?: 'pc',
                $this->symbol,
                number_format((float) $r->rev, 2)
            );
        }

        return implode("\n", $out);
    }

    protected function partyLedger(User $user, array $args): string
    {
        $type   = strtolower((string) ($args['party_type'] ?? 'customer'));
        $search = trim((string) ($args['search'] ?? ''));

        if ($search === '') {
            return 'Party ka naam ya phone dein.';
        }

        if ($type === 'supplier') {
            if (! $this->permissions->canReadForUser($user, 'suppliers')) {
                return 'Aapke account ko Supplier / Vendor ledger dekhne ki permission nahi hai.';
            }

            $suppliers = Supplier::where('name', 'like', "%{$search}%")
                ->orWhere('phone', 'like', "%{$search}%")
                ->limit(5)
                ->get();

            if ($suppliers->isEmpty()) {
                return "Supplier '{$search}' nahi mila.";
            }

            $out = [];
            foreach ($suppliers as $s) {
                $agg = Purchase::where('supplier_id', $s->id)
                    ->where('is_cancelled', false)
                    ->selectRaw('COUNT(*) as cnt, COALESCE(SUM(total_cost),0) as total, COALESCE(SUM(paid_amount),0) as paid')
                    ->first();
                $out[] = sprintf(
                    'SUPPLIER %s (%s): Current Payable Balance %s%s | Bills: %d | Total Purchase: %s%s | Paid: %s%s',
                    $s->name,
                    $s->phone ?: 'No phone',
                    $this->symbol,
                    number_format((float) $s->balance, 2),
                    (int) $agg->cnt,
                    $this->symbol,
                    number_format((float) $agg->total, 2),
                    $this->symbol,
                    number_format((float) $agg->paid, 2)
                );
            }

            return implode("\n", $out);
        }

        if (! $this->permissions->canReadForUser($user, 'customers')) {
            return 'Aapke account ko Customer ledger dekhne ki permission nahi hai.';
        }

        $customers = Customer::where('name', 'like', "%{$search}%")
            ->orWhere('phone', 'like', "%{$search}%")
            ->limit(5)
            ->get();

        if ($customers->isEmpty()) {
            return "Customer '{$search}' nahi mila.";
        }

        $out = [];
        foreach ($customers as $c) {
            $agg = Sale::where('customer_id', $c->id)
                ->where('is_cancelled', false)
                ->where('is_held', false)
                ->selectRaw('COUNT(*) as cnt, COALESCE(SUM(total),0) as total, COALESCE(SUM(paid_amount),0) as paid')
                ->first();
            $out[] = sprintf(
                'CUSTOMER %s (%s): Current Due Balance %s%s | Invoices: %d | Total Sales: %s%s | Paid: %s%s',
                $c->name,
                $c->phone ?: 'No phone',
                $this->symbol,
                number_format((float) $c->balance, 2),
                (int) $agg->cnt,
                $this->symbol,
                number_format((float) $agg->total, 2),
                $this->symbol,
                number_format((float) $agg->paid, 2)
            );
        }

        return implode("\n", $out);
    }

    protected function productStock(User $user, array $args): string
    {
        if (! $this->permissions->canReadForUser($user, 'stock')) {
            return 'Aapke account ko Product Stock dekhne ki permission nahi hai.';
        }

        $search  = trim((string) ($args['search'] ?? ''));
        $lowOnly = ! empty($args['low_only']);

        $query = Product::query();
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('barcode', 'like', "%{$search}%");
            });
        }
        if ($lowOnly) {
            $query->whereColumn('quantity', '<=', 'min_stock_alert');
        }

        $products = $query->orderBy('quantity')->limit(12)->get(['name', 'barcode', 'quantity', 'min_stock_alert', 'unit', 'selling_price']);
        if ($products->isEmpty()) {
            return $lowOnly ? 'Koi product low stock nahi hai.' : "Product '{$search}' nahi mila.";
        }

        $out = [$lowOnly ? 'LOW / OUT OF STOCK PRODUCTS:' : 'PRODUCT STOCK DETAILS:'];
        foreach ($products as $p) {
            $status = (float) $p->quantity <= 0 ? 'OUT OF STOCK' : ((float) $p->quantity <= (float) $p->min_stock_alert ? 'LOW' : 'OK');
            $out[]  = sprintf(
                '- %s [%s]: Stock %s %s (%s) | Rate: %s%s',
                $p->name,
                $p->barcode ?: '-',
                rtrim(rtrim(number_format((float) $p->quantity, 2), '0'), '.'),
                $p->unit ?: 'pc',
                $status,
                $this->symbol,
                number_format((float) $p->selling_price, 2)
            );
        }

        return implode("\n", $out);
    }
}
