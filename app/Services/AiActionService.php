<?php

namespace App\Services;

use App\Models\Account;
use App\Models\AiActionProposal;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\FinanceTransaction;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Whitelist of actions the AI assistant may propose.
 *
 * The AI never touches the database: it only picks one of these actions with
 * arguments. Every action is validated against real data here, and only runs
 * after the user confirms the proposal from the chat card.
 */
class AiActionService
{
    protected CustomerPaymentService $payments;

    protected ExpenseService $expenses;

    protected InventoryService $inventory;

    protected AiPermissionService $aiPermissions;

    protected AiExtendedActionService $extended;

    public function __construct(
        CustomerPaymentService $payments,
        ExpenseService $expenses,
        InventoryService $inventory,
        ?AiPermissionService $aiPermissions = null,
        ?AiExtendedActionService $extended = null
    ) {
        $this->payments      = $payments;
        $this->expenses      = $expenses;
        $this->inventory     = $inventory;
        $this->aiPermissions = $aiPermissions ?? app(AiPermissionService::class);
        $this->extended      = $extended ?? app(AiExtendedActionService::class);
    }

    /**
     * Tool definitions for the model, limited to what this user may do.
     */
    public function tools(User $user): array
    {
        $tools = [];

        foreach ($this->definitions() as $actionKey => $definition) {
            if (! $this->allowed($user, $actionKey, $definition['permissions'])) {
                continue;
            }

            $tools[] = [
                'type'     => 'function',
                'function' => $definition['schema'],
            ];
        }

        return $tools;
    }

    /**
     * Validate an AI tool call and turn it into a confirmable proposal.
     *
     * Returns a card: ['type', 'title', 'lines', 'payload']
     * or a read-only result: ['reply', 'print_url', 'print_label'].
     *
     * @throws \RuntimeException when the request is invalid or not permitted
     */
    public function propose(User $user, string $action, array $args): array
    {
        $definition = $this->definitions()[$action] ?? null;

        if (! $definition) {
            throw new \RuntimeException('Ye kaam AI support nahi karta. Sirf enabled actions kaam kar sakti hain.');
        }

        if (! $this->allowed($user, $action, $definition['permissions'])) {
            throw new \RuntimeException('AI ko is kaam ki ijazat nahi hai (AI permissions ya user role check karein).');
        }

        if (array_key_exists($action, $this->extended->definitions())) {
            return $this->extended->prepare($action, $args);
        }

        return match ($action) {
            'customer_payment'  => $this->prepareCustomerPayment($args),
            'add_expense'       => $this->prepareExpense($args),
            'stock_adjustment'  => $this->prepareStockAdjustment($args),
            'print_slip'        => $this->preparePrintSlip($args),
            default             => throw new \RuntimeException('Ye kaam AI support nahi karta.'),
        };
    }

    /**
     * Run a confirmed proposal. Must be called inside a transaction that has
     * locked the proposal row, so a double confirm can never post twice.
     *
     * @return array{message:string, print_url?:string, print_label?:string}
     */
    public function execute(AiActionProposal $proposal, User $user): array
    {
        $definition = $this->definitions()[$proposal->type] ?? null;

        if (! $definition) {
            throw new \RuntimeException('Unknown action: ' . $proposal->type);
        }

        if (! $this->allowed($user, $proposal->type, $definition['permissions'])) {
            throw new \RuntimeException('AI ko is kaam ki ijazat nahi hai (AI permissions ya user role check karein).');
        }

        $payload = $proposal->payload;

        $result = array_key_exists($proposal->type, $this->extended->definitions())
            ? $this->extended->execute($proposal->type, $payload, $user)
            : match ($proposal->type) {
                'customer_payment' => $this->executeCustomerPayment($payload, $user),
                'add_expense'      => $this->executeExpense($payload, $user),
                'stock_adjustment' => $this->executeStockAdjustment($payload, $user),
                default            => throw new \RuntimeException('Ye action ab support nahi karta.'),
            };

        AuditLog::record('AI Action', 'Confirmed ' . $proposal->type . ' via AI assistant (proposal #' . $proposal->id . '): ' . $result['message']);

        return $result;
    }

    // ---------------------------------------------------------------------
    // Action definitions
    // ---------------------------------------------------------------------

    protected function definitions(): array
    {
        return array_merge($this->coreDefinitions(), $this->extended->definitions());
    }

    protected function coreDefinitions(): array
    {
        return [
            'customer_payment' => [
                'permissions' => ['finance.payment_in', 'customers'],
                'schema' => [
                    'name'        => 'customer_payment',
                    'description' => 'Record money received from a customer against their udhaar (customer recovery / payment in). Use only when the user asks to receive or deposit a payment.',
                    'parameters'  => [
                        'type'       => 'object',
                        'properties' => [
                            'customer' => ['type' => 'string', 'description' => 'Customer name (use the exact name the user said) or customer id.'],
                            'amount'   => ['type' => 'number', 'description' => 'Amount received, greater than zero.'],
                            'account'  => ['type' => 'string', 'description' => 'Cash/bank account name, e.g. "Cash" or the bank name. Optional, defaults to the cash account.'],
                            'note'     => ['type' => 'string', 'description' => 'Optional short note for the voucher.'],
                        ],
                        'required'   => ['customer', 'amount'],
                    ],
                ],
            ],

            'add_expense' => [
                'permissions' => ['expenses.create', 'expenses'],
                'schema' => [
                    'name'        => 'add_expense',
                    'description' => 'Record a shop expense (bijli bill, kiraya, transport, chai etc.) and deduct it from a cash/bank account.',
                    'parameters'  => [
                        'type'       => 'object',
                        'properties' => [
                            'category'    => ['type' => 'string', 'description' => 'Expense category, e.g. "Electricity", "Rent", "Transport".'],
                            'amount'      => ['type' => 'number', 'description' => 'Expense amount, greater than zero.'],
                            'account'     => ['type' => 'string', 'description' => 'Cash/bank account name. Optional, defaults to the cash account.'],
                            'description' => ['type' => 'string', 'description' => 'Optional detail about the expense.'],
                        ],
                        'required'   => ['category', 'amount'],
                    ],
                ],
            ],

            'stock_adjustment' => [
                'permissions' => ['stock_adjustments.create', 'stock-adjustments'],
                'schema' => [
                    'name'        => 'stock_adjustment',
                    'description' => 'Change stock of a simple product: add, subtract, or set the exact quantity. Do not use for volume/variant products.',
                    'parameters'  => [
                        'type'       => 'object',
                        'properties' => [
                            'product'  => ['type' => 'string', 'description' => 'Product name.'],
                            'action'   => ['type' => 'string', 'enum' => ['add', 'subtract', 'set'], 'description' => 'add = stock barhao, subtract = stock kam karo, set = exact quantity.'],
                            'quantity' => ['type' => 'number', 'description' => 'Quantity for the chosen action, greater than zero.'],
                            'reason'   => ['type' => 'string', 'description' => 'Optional reason, e.g. "damaged", "counting correction".'],
                        ],
                        'required'   => ['product', 'action', 'quantity'],
                    ],
                ],
            ],

            'print_slip' => [
                'permissions' => [],
                'schema' => [
                    'name'        => 'print_slip',
                    'description' => 'Give the printable link for a payment voucher or a sale invoice. Use when the user asks to print a slip, receipt or voucher.',
                    'parameters'  => [
                        'type'       => 'object',
                        'properties' => [
                            'voucher'  => ['type' => 'string', 'description' => 'Voucher number, e.g. PIN-20261206-0001. Optional.'],
                            'invoice'  => ['type' => 'string', 'description' => 'Sale invoice number, e.g. INV-20261206-ABC12. Optional.'],
                            'customer' => ['type' => 'string', 'description' => 'Customer name to use their latest payment voucher or latest sale invoice. Optional.'],
                        ],
                    ],
                ],
            ],
        ];
    }

    protected function allowed(User $user, string $action, array $permissions): bool
    {
        if (! $this->aiPermissions->canRunAction($user, $action)) {
            return false;
        }

        if (empty($permissions)) {
            return true;
        }

        return $user->hasAnyPermission($permissions);
    }

    protected function enforceAmountLimit(string $action, float $amount): void
    {
        $limit = $this->aiPermissions->actionMaxAmount($action);
        if ($limit !== null && $amount > $limit) {
            throw new \RuntimeException('AI limit exceeded: is kaam ke liye max ' . $this->money($limit) . ' ki ijazat hai.');
        }
    }

    // ---------------------------------------------------------------------
    // Preparation (validation + human readable card)
    // ---------------------------------------------------------------------

    protected function prepareCustomerPayment(array $args): array
    {
        $customer = $this->resolveCustomer((string) ($args['customer'] ?? ''));
        $amount   = $this->positiveAmount($args['amount'] ?? null, 'Payment amount');
        $this->enforceAmountLimit('customer_payment', $amount);
        $account  = $this->resolveAccount($args['account'] ?? null);
        $note     = $this->cleanText($args['note'] ?? null, 500);

        $balance = (float) $customer->balance;

        $lines = [
            'Customer: ' . $customer->name,
            'Amount: ' . $this->money($amount),
            'Account: ' . $account->name,
            'Date: ' . now()->format('d M Y'),
            'Udhaar: ' . $this->money($balance) . ' → ' . $this->money($balance - $amount),
        ];

        if ($note) {
            $lines[] = 'Note: ' . $note;
        }

        return [
            'type'    => 'customer_payment',
            'title'   => 'Payment jama karein?',
            'lines'   => $lines,
            'payload' => [
                'customer_id'    => $customer->id,
                'amount'         => $amount,
                'account_id'     => $account->id,
                'payment_method' => $account->name,
                'payment_date'   => now()->toDateString(),
                'note'           => $note,
            ],
        ];
    }

    protected function prepareExpense(array $args): array
    {
        $category = $this->cleanText($args['category'] ?? null, 100);
        if (! $category) {
            throw new \RuntimeException('Expense ki category batayein (jaise Electricity, Rent, Transport).');
        }

        $amount  = $this->positiveAmount($args['amount'] ?? null, 'Expense amount');
        $this->enforceAmountLimit('add_expense', $amount);
        $account = $this->resolveAccount($args['account'] ?? null);
        $desc    = $this->cleanText($args['description'] ?? null, 500);

        $lines = [
            'Category: ' . $category,
            'Amount: ' . $this->money($amount),
            'Account: ' . $account->name . ' (se minus hoga)',
            'Date: ' . now()->format('d M Y'),
        ];

        if ($desc) {
            $lines[] = 'Detail: ' . $desc;
        }

        return [
            'type'    => 'add_expense',
            'title'   => 'Expense record karein?',
            'lines'   => $lines,
            'payload' => [
                'category'     => $category,
                'amount'       => $amount,
                'account_id'   => $account->id,
                'description'  => $desc,
                'expense_date' => now()->toDateString(),
            ],
        ];
    }

    protected function prepareStockAdjustment(array $args): array
    {
        $product = $this->resolveProduct((string) ($args['product'] ?? ''));

        if ($product->isVolume()) {
            throw new \RuntimeException('"' . $product->name . '" volume product hai (bottle/pack). Us ka stock variant ke sath Stock Adjustments page se adjust karein.');
        }

        $action = strtolower(trim((string) ($args['action'] ?? '')));
        if (! in_array($action, ['add', 'subtract', 'set'], true)) {
            throw new \RuntimeException('Action add / subtract / set me se ek batayein.');
        }

        $quantity = $this->positiveAmount($args['quantity'] ?? null, 'Quantity');
        $reason   = $this->cleanText($args['reason'] ?? null, 255) ?: 'AI Assistant';
        $unit     = $product->unit ?: 'pc';
        $current  = (float) $product->quantity;

        if ($action === 'subtract' && $quantity > $current + 0.00001) {
            throw new \RuntimeException('Stock kam hai: "' . $product->name . '" me sirf ' . $this->qty($current) . ' ' . $unit . ' maujood hai.');
        }

        $newStock = match ($action) {
            'add'      => $current + $quantity,
            'subtract' => $current - $quantity,
            'set'      => $quantity,
        };

        return [
            'type'    => 'stock_adjustment',
            'title'   => 'Stock adjust karein?',
            'lines'   => [
                'Product: ' . $product->name,
                'Action: ' . $action,
                'Quantity: ' . $this->qty($quantity) . ' ' . $unit,
                'Stock: ' . $this->qty($current) . ' → ' . $this->qty($newStock) . ' ' . $unit,
                'Reason: ' . $reason,
            ],
            'payload' => [
                'product_id' => $product->id,
                'action'     => $action,
                'quantity'   => $quantity,
                'reason'     => $reason,
            ],
        ];
    }

    protected function preparePrintSlip(array $args): array
    {
        $voucher  = $this->cleanText($args['voucher'] ?? null, 100);
        $invoice  = $this->cleanText($args['invoice'] ?? null, 100);
        $customer = $this->cleanText($args['customer'] ?? null, 255);

        if ($voucher) {
            $transaction = FinanceTransaction::where('voucher_number', 'like', '%' . $voucher . '%')->latest('id')->first();
            if (! $transaction) {
                throw new \RuntimeException('Voucher "' . $voucher . '" nahi mila.');
            }

            return $this->voucherLink($transaction);
        }

        if ($invoice) {
            $sale = Sale::where('invoice_number', 'like', '%' . $invoice . '%')->latest('id')->first();
            if (! $sale) {
                throw new \RuntimeException('Invoice "' . $invoice . '" nahi mila.');
            }

            return $this->invoiceLink($sale);
        }

        if ($customer) {
            $found = $this->resolveCustomer($customer);

            $transaction = FinanceTransaction::where('customer_id', $found->id)
                ->where('type', 'payment_in')
                ->latest('id')
                ->first();

            if ($transaction) {
                return $this->voucherLink($transaction);
            }

            $sale = Sale::where('customer_id', $found->id)->latest('id')->first();
            if ($sale) {
                return $this->invoiceLink($sale);
            }

            throw new \RuntimeException('"' . $found->name . '" ka koi payment voucher ya sale invoice nahi mila.');
        }

        throw new \RuntimeException('Kis slip ka print chahiye? Voucher number, invoice number ya customer ka naam batayein.');
    }

    protected function voucherLink(FinanceTransaction $transaction): array
    {
        return [
            'reply'       => 'Voucher #' . $transaction->voucher_number . ' — ' . $this->money((float) $transaction->amount)
                . ' (' . $transaction->payment_method . ', ' . optional($transaction->payment_date)->format('d M Y') . ')',
            'print_url'   => route('admin.finance.voucher', $transaction),
            'print_label' => 'Payment slip kholain / print karein',
        ];
    }

    protected function invoiceLink(Sale $sale): array
    {
        return [
            'reply'       => 'Invoice #' . $sale->invoice_number . ' — ' . $this->money((float) $sale->total)
                . ' (' . \Carbon\Carbon::parse($sale->sale_date)->format('d M Y') . ')',
            'print_url'   => route('admin.sales.invoice', $sale),
            'print_label' => 'Sale invoice kholain / print karein',
        ];
    }

    // ---------------------------------------------------------------------
    // Execution (only after the user confirmed)
    // ---------------------------------------------------------------------

    protected function executeCustomerPayment(array $payload, User $user): array
    {
        $customer = Customer::lockForUpdate()->find($payload['customer_id'] ?? 0);
        if (! $customer) {
            throw new \RuntimeException('Customer ab maujood nahi. Dobara kahein.');
        }

        $account = Account::find($payload['account_id'] ?? 0);
        $amount  = (float) ($payload['amount'] ?? 0);

        if ($amount <= 0) {
            throw new \RuntimeException('Amount ghalat hai. Dobara kahein.');
        }

        $transaction = $this->payments->record(
            $customer,
            $account,
            $amount,
            $payload['payment_date'] ?? null,
            $payload['note'] ?? null,
            $user->id
        );

        $newBalance = (float) Customer::whereKey($customer->id)->value('balance');

        return [
            'message'     => 'Payment jama ho gaya — ' . $this->money($amount) . ' from ' . $customer->name
                . ' (' . ($account->name ?? 'Cash') . '). Naya udhaar: ' . $this->money($newBalance)
                . ($transaction ? ' • Voucher #' . $transaction->voucher_number : ''),
            'print_url'   => $transaction ? route('admin.finance.voucher', $transaction) : null,
            'print_label' => 'Payment slip print karein',
        ];
    }

    protected function executeExpense(array $payload, User $user): array
    {
        $account = Account::find($payload['account_id'] ?? 0);
        if (! $account) {
            throw new \RuntimeException('Account ab maujood nahi. Dobara kahein.');
        }

        $expense = $this->expenses->record([
            'category'     => $payload['category'] ?? 'Misc',
            'account_id'   => $account->id,
            'amount'       => (float) ($payload['amount'] ?? 0),
            'description'  => $payload['description'] ?? null,
            'expense_date' => $payload['expense_date'] ?? now()->toDateString(),
        ], $user->id);

        $transaction = FinanceTransaction::where('reference_number', 'EXP-' . $expense->id)->latest('id')->first();

        return [
            'message'     => 'Expense record ho gaya — ' . $this->money((float) $expense->amount) . ' (' . $expense->category . ') from ' . $account->name
                . ($transaction ? ' • Voucher #' . $transaction->voucher_number : ''),
            'print_url'   => $transaction ? route('admin.finance.voucher', $transaction) : null,
            'print_label' => 'Voucher print karein',
        ];
    }

    protected function executeStockAdjustment(array $payload, User $user): array
    {
        $product = Product::whereKey($payload['product_id'] ?? 0)->lockForUpdate()->first();
        if (! $product) {
            throw new \RuntimeException('Product ab maujood nahi. Dobara kahein.');
        }

        $action   = $payload['action'] ?? 'add';
        $quantity = (float) ($payload['quantity'] ?? 0);
        $unit     = $product->unit ?: 'pc';

        $options = [
            'warehouse_id'   => null,
            'variant_id'     => null,
            'type'           => 'AI Adjustment',
            'unit'           => $unit,
            'allow_negative' => $action === 'set',
            'reason'         => $payload['reason'] ?? 'AI Assistant',
        ];

        $adjustment = $action === 'set'
            ? $this->inventory->setTo($product, $quantity, $options)
            : $this->inventory->change($product, $action === 'subtract' ? -$quantity : $quantity, $options);

        AuditLog::record(
            'Stock Adjustment',
            "Product: {$product->name}, Type: AI Adjustment, Change: {$adjustment->quantity_change}, Reason: " . ($payload['reason'] ?? 'AI Assistant')
        );

        return [
            'message' => 'Stock update ho gaya — ' . $product->name . ': ' . $this->qty((float) $adjustment->previous_stock)
                . ' → ' . $this->qty((float) $adjustment->new_stock) . ' ' . $unit . '.',
        ];
    }

    // ---------------------------------------------------------------------
    // Lookup helpers
    // ---------------------------------------------------------------------

    protected function resolveCustomer(string $value): Customer
    {
        $value = trim($value);

        if ($value === '') {
            throw new \RuntimeException('Customer ka naam batayein.');
        }

        if (ctype_digit($value)) {
            $byId = Customer::find((int) $value);
            if ($byId) {
                return $byId;
            }
        }

        $exact = Customer::whereRaw('LOWER(name) = ?', [mb_strtolower($value)])->get();
        if ($exact->count() === 1) {
            return $exact->first();
        }

        $matches = Customer::where('name', 'like', '%' . $value . '%')
            ->orWhere('phone', 'like', '%' . $value . '%')
            ->orderBy('name')
            ->take(6)
            ->get();

        if ($matches->count() === 1) {
            return $matches->first();
        }

        if ($matches->isEmpty()) {
            throw new \RuntimeException('Customer "' . $value . '" nahi mila. Poora naam batayein ya Customers page se check karein.');
        }

        throw new \RuntimeException('Ek se zyada customer mil gaye: ' . $matches->pluck('name')->implode(', ') . '. Poora naam batayein.');
    }

    protected function resolveProduct(string $value): Product
    {
        $value = trim($value);

        if ($value === '') {
            throw new \RuntimeException('Product ka naam batayein.');
        }

        $exact = Product::whereRaw('LOWER(name) = ?', [mb_strtolower($value)])->first();
        if ($exact) {
            return $exact;
        }

        $matches = Product::where('name', 'like', '%' . $value . '%')
            ->orWhere('barcode', 'like', '%' . $value . '%')
            ->orderBy('name')
            ->take(6)
            ->get();

        if ($matches->count() === 1) {
            return $matches->first();
        }

        if ($matches->isEmpty()) {
            throw new \RuntimeException('Product "' . $value . '" nahi mila.');
        }

        throw new \RuntimeException('Ek se zyada product mil gaye: ' . $matches->pluck('name')->implode(', ') . '. Poora naam batayein.');
    }

    protected function resolveAccount($value): Account
    {
        $accounts = Account::where('is_active', true)->get();
        if ($accounts->isEmpty()) {
            $accounts = Account::all();
        }

        if ($accounts->isEmpty()) {
            throw new \RuntimeException('Koi cash/bank account nahi bana. Pehle Finance > Accounts me account banayein.');
        }

        $value = trim((string) $value);

        if ($value !== '') {
            $needle = mb_strtolower($value);

            $found = $accounts->first(fn ($a) => mb_strtolower($a->name) === $needle)
                ?: $accounts->first(fn ($a) => str_contains(mb_strtolower($a->name), $needle))
                ?: $accounts->first(fn ($a) => str_contains($needle, mb_strtolower($a->name)));

            if (! $found) {
                throw new \RuntimeException('Account "' . $value . '" nahi mila. Available: ' . $accounts->pluck('name')->implode(', '));
            }

            return $found;
        }

        return $accounts->first(fn ($a) => str_contains(mb_strtolower($a->name), 'cash')) ?: $accounts->first();
    }

    protected function positiveAmount($value, string $label): float
    {
        if (! is_numeric($value)) {
            throw new \RuntimeException($label . ' number me batayein.');
        }

        $amount = round((float) $value, 2);

        if ($amount <= 0) {
            throw new \RuntimeException($label . ' zero se zyada honi chahiye.');
        }

        if ($amount > 99999999) {
            throw new \RuntimeException($label . ' bohot zyada hai. Sahi amount batayein.');
        }

        return $amount;
    }

    protected function cleanText($value, int $max): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim(preg_replace('/\s+/', ' ', $value) ?? '');

        if ($value === '') {
            return null;
        }

        return mb_substr($value, 0, $max);
    }

    protected function money(float $amount): string
    {
        $symbol = (string) Setting::getValue('currency_symbol', 'Rs.');

        return $symbol . number_format($amount, 2);
    }

    protected function qty(float $quantity): string
    {
        return rtrim(rtrim(number_format($quantity, 2, '.', ''), '0'), '.') ?: '0';
    }
}
