<?php

namespace App\Services;

use App\Models\Account;
use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\FinanceTransaction;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\StockAdjustment;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseStock;
use Illuminate\Support\Facades\DB;

/**
 * The "doing" half of the AI assistant whitelist: sales, purchases, vendor
 * payments, account/stock transfers, create/edit of customer, vendor and
 * product, and cancel/delete of posted records.
 *
 * Nothing runs from here until the user presses Confirm on the chat card.
 * Every execute method opens its own DB transaction.
 */
class AiExtendedActionService
{
    protected InventoryService $inventory;

    protected AiPermissionService $permissions;

    protected AiRecordResolver $r;

    /** Actions allowed to admins only (cancelling / deleting posted records). */
    protected const ADMIN_ONLY = ['cancel_sale', 'cancel_purchase', 'delete_expense'];

    public function __construct(
        InventoryService $inventory,
        AiPermissionService $permissions,
        AiRecordResolver $resolver
    ) {
        $this->inventory   = $inventory;
        $this->permissions = $permissions;
        $this->r           = $resolver;
    }

    // ---------------------------------------------------------------------
    // Tool definitions
    // ---------------------------------------------------------------------

    public function definitions(): array
    {
        return [
            'quick_sale' => [
                'permissions' => ['sales.create', 'sales'],
                'schema' => [
                    'name'        => 'quick_sale',
                    'description' => 'Create a sale (POS bill) for one or more products. Use when the user says they sold something. Stock is deducted and the received money is added to the cash/bank account.',
                    'parameters'  => [
                        'type'       => 'object',
                        'properties' => [
                            'customer' => ['type' => 'string', 'description' => 'Customer name. Required for an udhaar/credit sale; omit for a walk-in cash sale.'],
                            'items'    => [
                                'type'        => 'array',
                                'description' => 'Products sold, one entry per product.',
                                'items'       => [
                                    'type'       => 'object',
                                    'properties' => [
                                        'product'  => ['type' => 'string', 'description' => 'Exact product name.'],
                                        'quantity' => ['type' => 'number', 'description' => 'Quantity greater than zero.'],
                                        'price'    => ['type' => 'number', 'description' => 'Optional selling price per unit. Defaults to the product selling price.'],
                                        'unit'     => ['type' => 'string', 'description' => 'Optional unit, e.g. pc, kg, or the product sub-unit (dozen, set).'],
                                    ],
                                    'required'   => ['product', 'quantity'],
                                ],
                            ],
                            'discount' => ['type' => 'number', 'description' => 'Optional discount amount on the whole bill.'],
                            'paid'     => ['type' => 'number', 'description' => 'Amount received now. Defaults to the full bill (cash sale).'],
                            'account'  => ['type' => 'string', 'description' => 'Cash/bank account name for the received money. Optional, defaults to the cash account.'],
                        ],
                        'required'   => ['items'],
                    ],
                ],
            ],

            'quick_purchase' => [
                'permissions' => ['purchases.create', 'purchases'],
                'schema' => [
                    'name'        => 'quick_purchase',
                    'description' => 'Create a purchase bill from a vendor. Goods stay in transit until a GRN is received, so stock is NOT added by this action.',
                    'parameters'  => [
                        'type'       => 'object',
                        'properties' => [
                            'supplier'            => ['type' => 'string', 'description' => 'Vendor / supplier name.'],
                            'supplier_invoice_no' => ['type' => 'string', 'description' => 'Optional vendor bill number.'],
                            'items'               => [
                                'type'        => 'array',
                                'description' => 'Purchased products, one entry per product.',
                                'items'       => [
                                    'type'       => 'object',
                                    'properties' => [
                                        'product'    => ['type' => 'string', 'description' => 'Exact product name.'],
                                        'quantity'   => ['type' => 'number', 'description' => 'Purchased quantity greater than zero.'],
                                        'cost_price' => ['type' => 'number', 'description' => 'Optional purchase cost per unit. Defaults to the product purchase price.'],
                                        'unit'       => ['type' => 'string', 'description' => 'Optional unit, e.g. pc, kg, or the product sub-unit.'],
                                    ],
                                    'required'   => ['product', 'quantity'],
                                ],
                            ],
                            'discount' => ['type' => 'number', 'description' => 'Optional discount on the bill.'],
                            'paid'     => ['type' => 'number', 'description' => 'Amount paid to the vendor now. Optional, defaults to 0 (full udhaar).'],
                            'account'  => ['type' => 'string', 'description' => 'Cash/bank account the payment came from. Optional.'],
                        ],
                        'required'   => ['supplier', 'items'],
                    ],
                ],
            ],

            'vendor_payment' => [
                'permissions' => ['finance.payment_out', 'suppliers.payment'],
                'schema' => [
                    'name'        => 'vendor_payment',
                    'description' => 'Pay money to a vendor against their payable balance (payment out).',
                    'parameters'  => [
                        'type'       => 'object',
                        'properties' => [
                            'supplier' => ['type' => 'string', 'description' => 'Vendor name.'],
                            'amount'   => ['type' => 'number', 'description' => 'Amount paid, greater than zero.'],
                            'account'  => ['type' => 'string', 'description' => 'Cash/bank account name. Optional, defaults to the cash account.'],
                            'note'     => ['type' => 'string', 'description' => 'Optional short note for the voucher.'],
                        ],
                        'required'   => ['supplier', 'amount'],
                    ],
                ],
            ],

            'account_transfer' => [
                'permissions' => ['finance.transfers'],
                'schema' => [
                    'name'        => 'account_transfer',
                    'description' => 'Transfer money between two cash/bank accounts (e.g. Cash to Bank).',
                    'parameters'  => [
                        'type'       => 'object',
                        'properties' => [
                            'from_account' => ['type' => 'string', 'description' => 'Account money is taken from.'],
                            'to_account'   => ['type' => 'string', 'description' => 'Account money is going to.'],
                            'amount'       => ['type' => 'number', 'description' => 'Amount greater than zero.'],
                            'note'         => ['type' => 'string', 'description' => 'Optional note.'],
                        ],
                        'required'   => ['from_account', 'to_account', 'amount'],
                    ],
                ],
            ],

            'stock_transfer' => [
                'permissions' => ['stock_transfers.create', 'stock_transfers'],
                'schema' => [
                    'name'        => 'stock_transfer',
                    'description' => 'Move stock of one product from one warehouse to another.',
                    'parameters'  => [
                        'type'       => 'object',
                        'properties' => [
                            'product'       => ['type' => 'string', 'description' => 'Exact product name.'],
                            'from_warehouse' => ['type' => 'string', 'description' => 'Warehouse the stock leaves from.'],
                            'to_warehouse'   => ['type' => 'string', 'description' => 'Warehouse the stock goes to.'],
                            'quantity'       => ['type' => 'number', 'description' => 'Quantity greater than zero.'],
                        ],
                        'required'   => ['product', 'from_warehouse', 'to_warehouse', 'quantity'],
                    ],
                ],
            ],

            'create_customer' => [
                'permissions' => ['customers.create', 'customers'],
                'schema' => [
                    'name'        => 'create_customer',
                    'description' => 'Create a new customer record. Use only when the user asks to add a customer.',
                    'parameters'  => [
                        'type'       => 'object',
                        'properties' => [
                            'name'    => ['type' => 'string', 'description' => 'Customer full name.'],
                            'phone'   => ['type' => 'string', 'description' => 'Optional phone number.'],
                            'address' => ['type' => 'string', 'description' => 'Optional address.'],
                        ],
                        'required'   => ['name'],
                    ],
                ],
            ],

            'create_supplier' => [
                'permissions' => ['suppliers.create', 'suppliers'],
                'schema' => [
                    'name'        => 'create_supplier',
                    'description' => 'Create a new vendor / supplier record.',
                    'parameters'  => [
                        'type'       => 'object',
                        'properties' => [
                            'name'    => ['type' => 'string', 'description' => 'Vendor full name.'],
                            'phone'   => ['type' => 'string', 'description' => 'Optional phone number.'],
                            'address' => ['type' => 'string', 'description' => 'Optional address.'],
                        ],
                        'required'   => ['name'],
                    ],
                ],
            ],

            'create_product' => [
                'permissions' => ['products.create', 'products'],
                'schema' => [
                    'name'        => 'create_product',
                    'description' => 'Create a new simple (normal) product with optional opening stock. Do not use for volume/liquid products with variants.',
                    'parameters'  => [
                        'type'       => 'object',
                        'properties' => [
                            'name'          => ['type' => 'string', 'description' => 'Product name.'],
                            'unit'          => ['type' => 'string', 'description' => 'Unit such as pc, kg, meter. Optional, defaults to pc.'],
                            'selling_price' => ['type' => 'number', 'description' => 'Selling price per unit.'],
                            'purchase_price' => ['type' => 'number', 'description' => 'Optional purchase/cost price per unit.'],
                            'quantity'      => ['type' => 'number', 'description' => 'Optional opening stock quantity.'],
                            'min_stock_alert' => ['type' => 'number', 'description' => 'Optional low stock alert level.'],
                        ],
                        'required'   => ['name', 'selling_price'],
                    ],
                ],
            ],

            'create_test_products' => [
                'permissions' => ['products.create', 'products'],
                'schema' => [
                    'name'        => 'create_test_products',
                    'description' => 'Create placeholder products specifically for testing, demo, sample, or dummy data requests. If the user does not specify a count, create 10. Names are generated as Test Product NN, selling price is 100, purchase price is 50, unit is pc, and opening stock is 0. Do not ask for product details for an explicit test-products request.',
                    'parameters'  => [
                        'type'       => 'object',
                        'properties' => [
                            'count' => ['type' => 'integer', 'description' => 'Number of test products, 1 to 20. Defaults to 10.'],
                        ],
                    ],
                ],
            ],

            'update_customer' => [
                'permissions' => ['customers.edit', 'customers'],
                'schema' => [
                    'name'        => 'update_customer',
                    'description' => 'Edit an existing customer name, phone or address.',
                    'parameters'  => [
                        'type'       => 'object',
                        'properties' => [
                            'customer' => ['type' => 'string', 'description' => 'Existing customer name.'],
                            'name'     => ['type' => 'string', 'description' => 'New name, if changing.'],
                            'phone'    => ['type' => 'string', 'description' => 'New phone, if changing.'],
                            'address'  => ['type' => 'string', 'description' => 'New address, if changing.'],
                        ],
                        'required'   => ['customer'],
                    ],
                ],
            ],

            'update_supplier' => [
                'permissions' => ['suppliers.edit', 'suppliers'],
                'schema' => [
                    'name'        => 'update_supplier',
                    'description' => 'Edit an existing vendor name, phone or address.',
                    'parameters'  => [
                        'type'       => 'object',
                        'properties' => [
                            'supplier' => ['type' => 'string', 'description' => 'Existing vendor name.'],
                            'name'     => ['type' => 'string', 'description' => 'New name, if changing.'],
                            'phone'    => ['type' => 'string', 'description' => 'New phone, if changing.'],
                            'address'  => ['type' => 'string', 'description' => 'New address, if changing.'],
                        ],
                        'required'   => ['supplier'],
                    ],
                ],
            ],

            'update_product' => [
                'permissions' => ['products.edit', 'products'],
                'schema' => [
                    'name'        => 'update_product',
                    'description' => 'Edit a product name, selling price, purchase price or low stock alert. Stock quantity is changed only through stock adjustment.',
                    'parameters'  => [
                        'type'       => 'object',
                        'properties' => [
                            'product'        => ['type' => 'string', 'description' => 'Existing product name.'],
                            'name'           => ['type' => 'string', 'description' => 'New name, if changing.'],
                            'selling_price'  => ['type' => 'number', 'description' => 'New selling price, if changing.'],
                            'purchase_price' => ['type' => 'number', 'description' => 'New purchase price, if changing.'],
                            'min_stock_alert' => ['type' => 'number', 'description' => 'New low stock alert level, if changing.'],
                        ],
                        'required'   => ['product'],
                    ],
                ],
            ],

            'cancel_sale' => [
                'permissions' => ['sales.delete', 'sales'],
                'schema' => [
                    'name'        => 'cancel_sale',
                    'description' => 'Cancel / void an existing sale invoice. Reverts stock, customer udhaar and the account payment. Admin only.',
                    'parameters'  => [
                        'type'       => 'object',
                        'properties' => [
                            'invoice' => ['type' => 'string', 'description' => 'Invoice number, e.g. INV-0007.'],
                            'reason'  => ['type' => 'string', 'description' => 'Why the sale is being cancelled (kept in the audit log).'],
                        ],
                        'required'   => ['invoice', 'reason'],
                    ],
                ],
            ],

            'cancel_purchase' => [
                'permissions' => ['purchases.delete', 'purchases'],
                'schema' => [
                    'name'        => 'cancel_purchase',
                    'description' => 'Cancel / void an existing purchase bill. Reverts received stock, vendor payable and the account payment. Admin only.',
                    'parameters'  => [
                        'type'       => 'object',
                        'properties' => [
                            'purchase_number' => ['type' => 'string', 'description' => 'Purchase bill number, e.g. PUR-0004.'],
                            'reason'          => ['type' => 'string', 'description' => 'Why the purchase is being cancelled.'],
                        ],
                        'required'   => ['purchase_number', 'reason'],
                    ],
                ],
            ],

            'delete_expense' => [
                'permissions' => ['expenses.delete', 'expenses'],
                'schema' => [
                    'name'        => 'delete_expense',
                    'description' => 'Delete a recorded expense and refund it back to the account. Admin only.',
                    'parameters'  => [
                        'type'       => 'object',
                        'properties' => [
                            'category' => ['type' => 'string', 'description' => 'Expense category, e.g. Electricity.'],
                            'amount'   => ['type' => 'number', 'description' => 'Expense amount, used to find the record.'],
                            'date'     => ['type' => 'string', 'description' => 'Optional expense date (YYYY-MM-DD) to narrow the search.'],
                            'reason'   => ['type' => 'string', 'description' => 'Why the expense is being deleted.'],
                        ],
                        'required'   => ['category', 'amount', 'reason'],
                    ],
                ],
            ],
        ];
    }

    // ---------------------------------------------------------------------
    // Preparation (validate against real data, build the confirm card)
    // ---------------------------------------------------------------------

    public function prepare(string $action, array $args): array
    {
        return match ($action) {
            'quick_sale'      => $this->prepareQuickSale($args),
            'quick_purchase'  => $this->prepareQuickPurchase($args),
            'vendor_payment'  => $this->prepareVendorPayment($args),
            'account_transfer' => $this->prepareAccountTransfer($args),
            'stock_transfer'  => $this->prepareStockTransfer($args),
            'create_customer' => $this->prepareCreateCustomer($args),
            'create_supplier' => $this->prepareCreateSupplier($args),
            'create_product'  => $this->prepareCreateProduct($args),
            'create_test_products' => $this->prepareCreateTestProducts($args),
            'update_customer' => $this->prepareUpdateCustomer($args),
            'update_supplier' => $this->prepareUpdateSupplier($args),
            'update_product'  => $this->prepareUpdateProduct($args),
            'cancel_sale'     => $this->prepareCancelSale($args),
            'cancel_purchase' => $this->prepareCancelPurchase($args),
            'delete_expense'  => $this->prepareDeleteExpense($args),
        };
    }

    protected function prepareQuickSale(array $args): array
    {
        $customer = null;
        $name = $this->r->cleanText($args['customer'] ?? null, 255);
        if ($name) {
            $customer = $this->r->resolveCustomer($name);
        }

        $built    = $this->saleLines($args['items'] ?? []);
        $subtotal = $built['subtotal'];
        $discount = $this->r->nonNegative($args['discount'] ?? 0, 'Discount');

        if ($discount > $subtotal) {
            throw new \RuntimeException('Discount bill se zyada nahi ho sakta.');
        }

        $total = round($subtotal - $discount, 2);
        $paid  = array_key_exists('paid', $args) && $args['paid'] !== null && $args['paid'] !== ''
            ? $this->r->nonNegative($args['paid'], 'Paid amount')
            : $total;

        if ($paid > $total + 0.00001) {
            throw new \RuntimeException('Paid amount bill total se zyada hai. Sahi amount batayein.');
        }

        $due = round($total - $paid, 2);
        if ($due > 0 && ! $customer) {
            throw new \RuntimeException('Udhaar sale ke liye customer ka naam batayein (walk-in cash sale me poora paisa lena hoga).');
        }

        $account = $this->r->resolveAccount($args['account'] ?? null);
        $this->enforceLimit('quick_sale', $total);

        $lines = $this->describeSaleLines($built['lines']);
        $lines[] = 'Subtotal: ' . $this->r->money($subtotal);
        if ($discount > 0) {
            $lines[] = 'Discount: -' . $this->r->money($discount);
        }
        $lines[] = 'Total: ' . $this->r->money($total);
        $lines[] = 'Received: ' . $this->r->money($paid) . ' (' . $account->name . ')';
        $lines[] = 'Udhaar: ' . $this->r->money($due);
        $lines[] = 'Customer: ' . ($customer->name ?? 'Walk-in');
        $lines[] = 'Date: ' . now()->format('d M Y');

        return [
            'type'    => 'quick_sale',
            'title'   => 'Sale create karein?',
            'lines'   => $lines,
            'payload' => [
                'customer_id'    => $customer?->id,
                'items'          => $built['lines'],
                'subtotal'       => $subtotal,
                'discount'       => $discount,
                'total'          => $total,
                'paid'           => $paid,
                'account_id'     => $account->id,
                'payment_method' => $account->name,
                'sale_date'      => now()->toDateString(),
            ],
        ];
    }

    protected function prepareQuickPurchase(array $args): array
    {
        $supplier = $this->r->resolveSupplier((string) ($args['supplier'] ?? ''));
        $built    = $this->purchaseLines($args['items'] ?? []);
        $discount = $this->r->nonNegative($args['discount'] ?? 0, 'Discount');
        $subtotal = $built['subtotal'];

        if ($discount > $subtotal) {
            throw new \RuntimeException('Discount bill se zyada nahi ho sakta.');
        }

        $total = round($subtotal - $discount, 2);
        $paid  = $this->r->nonNegative($args['paid'] ?? 0, 'Paid amount');

        if ($paid > $total + 0.00001) {
            throw new \RuntimeException('Paid amount bill total se zyada hai.');
        }

        $account = $paid > 0 ? $this->r->resolveAccount($args['account'] ?? null) : null;
        $this->enforceLimit('quick_purchase', $total);

        $lines = $this->describePurchaseLines($built['lines']);
        $lines[] = 'Subtotal: ' . $this->r->money($subtotal);
        if ($discount > 0) {
            $lines[] = 'Discount: -' . $this->r->money($discount);
        }
        $lines[] = 'Total: ' . $this->r->money($total);
        $lines[] = 'Paid now: ' . $this->r->money($paid) . ($account ? ' (' . $account->name . ')' : '');
        $lines[] = 'Vendor payable: ' . $this->r->money($total - $paid);
        $lines[] = 'Vendor: ' . $supplier->name;
        $lines[] = 'Note: goods "in transit" rahengi; stock GRN receive karne par aayega.';

        return [
            'type'    => 'quick_purchase',
            'title'   => 'Purchase bill create karein?',
            'lines'   => $lines,
            'payload' => [
                'supplier_id'     => $supplier->id,
                'supplier_invoice_no' => $this->r->cleanText($args['supplier_invoice_no'] ?? null, 100),
                'items'           => $built['lines'],
                'subtotal'        => $subtotal,
                'discount'        => $discount,
                'total'           => $total,
                'paid'            => $paid,
                'account_id'      => $account?->id,
                'payment_method'  => $account?->name ?? 'Cash',
                'purchase_date'   => now()->toDateString(),
            ],
        ];
    }

    protected function prepareVendorPayment(array $args): array
    {
        $supplier = $this->r->resolveSupplier((string) ($args['supplier'] ?? ''));
        $amount   = $this->r->positiveAmount($args['amount'] ?? null, 'Payment amount');
        $account  = $this->r->resolveAccount($args['account'] ?? null);
        $note     = $this->r->cleanText($args['note'] ?? null, 500);

        $this->enforceLimit('vendor_payment', $amount);

        $payable = (float) $supplier->balance;

        $lines = [
            'Vendor: ' . $supplier->name,
            'Amount: ' . $this->r->money($amount),
            'From account: ' . $account->name,
            'Payable: ' . $this->r->money($payable) . ' → ' . $this->r->money($payable - $amount),
            'Date: ' . now()->format('d M Y'),
        ];
        if ($note) {
            $lines[] = 'Note: ' . $note;
        }

        return [
            'type'    => 'vendor_payment',
            'title'   => 'Vendor ko payment karein?',
            'lines'   => $lines,
            'payload' => [
                'supplier_id'  => $supplier->id,
                'amount'       => $amount,
                'account_id'   => $account->id,
                'payment_date' => now()->toDateString(),
                'note'         => $note,
            ],
        ];
    }

    protected function prepareAccountTransfer(array $args): array
    {
        $from   = $this->r->resolveAccount($args['from_account'] ?? null);
        $to     = $this->r->resolveAccount($args['to_account'] ?? null);
        $amount = $this->r->positiveAmount($args['amount'] ?? null, 'Transfer amount');
        $note   = $this->r->cleanText($args['note'] ?? null, 500);

        if ((int) $from->id === (int) $to->id) {
            throw new \RuntimeException('From aur To account alag alag hone chahiye.');
        }

        $this->enforceLimit('account_transfer', $amount);

        if ((float) $from->current_balance + 0.00001 < $amount) {
            throw new \RuntimeException('"' . $from->name . '" me sirf ' . $this->r->money((float) $from->current_balance) . ' maujood hai.');
        }

        $lines = [
            'From: ' . $from->name . ' (' . $this->r->money((float) $from->current_balance) . ')',
            'To: ' . $to->name . ' (' . $this->r->money((float) $to->current_balance) . ')',
            'Amount: ' . $this->r->money($amount),
            'Date: ' . now()->format('d M Y'),
        ];
        if ($note) {
            $lines[] = 'Note: ' . $note;
        }

        return [
            'type'    => 'account_transfer',
            'title'   => 'Accounts ke darmiyan transfer karein?',
            'lines'   => $lines,
            'payload' => [
                'from_account_id' => $from->id,
                'to_account_id'   => $to->id,
                'amount'          => $amount,
                'payment_date'    => now()->toDateString(),
                'note'            => $note,
            ],
        ];
    }

    protected function prepareStockTransfer(array $args): array
    {
        $product = $this->r->resolveProduct((string) ($args['product'] ?? ''));

        if ($product->isVolume()) {
            throw new \RuntimeException('"' . $product->name . '" volume product hai; us ka transfer variant ke sath manual page se karein.');
        }

        $from     = $this->r->resolveWarehouse((string) ($args['from_warehouse'] ?? ''));
        $to       = $this->r->resolveWarehouse((string) ($args['to_warehouse'] ?? ''));
        $quantity = $this->r->positiveAmount($args['quantity'] ?? null, 'Quantity');

        if ((int) $from->id === (int) $to->id) {
            throw new \RuntimeException('From aur To warehouse alag hone chahiye.');
        }

        $available = (float) WarehouseStock::where('warehouse_id', $from->id)
            ->where('product_id', $product->id)
            ->where('variant_id', 0)
            ->sum('quantity');

        if ($available + 0.00001 < $quantity) {
            throw new \RuntimeException('"' . $from->name . '" me "' . $product->name . '" ka stock sirf ' . $this->r->qty($available) . ' hai.');
        }

        $unit = $product->unit ?: 'pc';

        return [
            'type'    => 'stock_transfer',
            'title'   => 'Stock transfer karein?',
            'lines'   => [
                'Product: ' . $product->name,
                'Quantity: ' . $this->r->qty($quantity) . ' ' . $unit,
                'From: ' . $from->name . ' (' . $this->r->qty($available) . ' ' . $unit . ')',
                'To: ' . $to->name,
                'Date: ' . now()->format('d M Y'),
            ],
            'payload' => [
                'product_id'      => $product->id,
                'from_warehouse'  => $from->id,
                'to_warehouse'    => $to->id,
                'quantity'        => $quantity,
                'unit'            => $unit,
            ],
        ];
    }

    protected function prepareCreateCustomer(array $args): array
    {
        $name    = $this->r->cleanText($args['name'] ?? null, 255);
        $phone   = $this->r->cleanText($args['phone'] ?? null, 20);
        $address = $this->r->cleanText($args['address'] ?? null, 500);

        if (! $name) {
            throw new \RuntimeException('Customer ka naam batayein.');
        }

        if (Customer::whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->exists()) {
            throw new \RuntimeException('"' . $name . '" naam ka customer pehle se maujood hai.');
        }

        $lines = ['Name: ' . $name];
        if ($phone) {
            $lines[] = 'Phone: ' . $phone;
        }
        if ($address) {
            $lines[] = 'Address: ' . $address;
        }

        return [
            'type'    => 'create_customer',
            'title'   => 'Naya customer banayein?',
            'lines'   => $lines,
            'payload' => ['name' => $name, 'phone' => $phone, 'address' => $address],
        ];
    }

    protected function prepareCreateSupplier(array $args): array
    {
        $name    = $this->r->cleanText($args['name'] ?? null, 255);
        $phone   = $this->r->cleanText($args['phone'] ?? null, 20);
        $address = $this->r->cleanText($args['address'] ?? null, 500);

        if (! $name) {
            throw new \RuntimeException('Vendor ka naam batayein.');
        }

        if (Supplier::whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->exists()) {
            throw new \RuntimeException('"' . $name . '" naam ka vendor pehle se maujood hai.');
        }

        $lines = ['Name: ' . $name];
        if ($phone) {
            $lines[] = 'Phone: ' . $phone;
        }
        if ($address) {
            $lines[] = 'Address: ' . $address;
        }

        return [
            'type'    => 'create_supplier',
            'title'   => 'Naya vendor banayein?',
            'lines'   => $lines,
            'payload' => ['name' => $name, 'phone' => $phone, 'address' => $address],
        ];
    }

    protected function prepareCreateProduct(array $args): array
    {
        $name    = $this->r->cleanText($args['name'] ?? null, 255);
        $unit    = $this->r->cleanText($args['unit'] ?? null, 20) ?: 'pc';
        $selling = $this->r->nonNegative($args['selling_price'] ?? null, 'Selling price');
        $cost    = $this->r->nonNegative($args['purchase_price'] ?? 0, 'Purchase price');
        $qty     = $this->r->nonNegative($args['quantity'] ?? 0, 'Opening stock');
        $alert   = $this->r->nonNegative($args['min_stock_alert'] ?? 0, 'Low stock alert');

        if (! $name) {
            throw new \RuntimeException('Product ka naam batayein.');
        }

        if (Product::whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->exists()) {
            throw new \RuntimeException('"' . $name . '" naam ka product pehle se maujood hai.');
        }

        return [
            'type'    => 'create_product',
            'title'   => 'Naya product banayein?',
            'lines'   => [
                'Name: ' . $name,
                'Unit: ' . $unit,
                'Selling price: ' . $this->r->money($selling),
                'Purchase price: ' . $this->r->money($cost),
                'Opening stock: ' . $this->r->qty($qty) . ' ' . $unit,
            ],
            'payload' => [
                'name'            => $name,
                'unit'            => $unit,
                'selling_price'   => $selling,
                'purchase_price'  => $cost,
                'quantity'        => $qty,
                'min_stock_alert' => $alert,
            ],
        ];
    }

    protected function prepareCreateTestProducts(array $args): array
    {
        $count = filter_var($args['count'] ?? 10, FILTER_VALIDATE_INT);
        if ($count === false || $count < 1 || $count > 20) {
            throw new \RuntimeException('Test products ki tadaad 1 se 20 ke darmiyan honi chahiye.');
        }

        $products = [];
        $index = 1;
        while (count($products) < $count) {
            $name = sprintf('Test Product %02d', $index++);
            if (Product::whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->exists()) {
                continue;
            }

            $products[] = [
                'name'            => $name,
                'unit'            => 'pc',
                'selling_price'   => 100,
                'purchase_price'  => 50,
                'quantity'        => 0,
                'min_stock_alert' => 0,
            ];
        }

        $lines = [
            'Count: ' . count($products),
            'Selling price: 100 each; purchase price: 50 each; opening stock: 0',
        ];
        foreach ($products as $product) {
            $lines[] = $product['name'];
        }

        return [
            'type'    => 'create_test_products',
            'title'   => count($products) . ' test products banayein?',
            'lines'   => $lines,
            'payload' => ['products' => $products],
        ];
    }

    protected function prepareUpdateCustomer(array $args): array
    {
        $customer = $this->r->resolveCustomer((string) ($args['customer'] ?? ''));
        $changes  = $this->textChanges($args, ['name' => 255, 'phone' => 20, 'address' => 500]);

        if (empty($changes)) {
            throw new \RuntimeException('Kya change karna hai? Naya name, phone ya address batayein.');
        }

        if (isset($changes['name'])
            && Customer::whereRaw('LOWER(name) = ?', [mb_strtolower($changes['name'])])
                ->where('id', '!=', $customer->id)
                ->exists()) {
            throw new \RuntimeException('"' . $changes['name'] . '" naam ka doosra customer pehle se maujood hai.');
        }

        $lines = ['Customer: ' . $customer->name];
        foreach ($changes as $field => $value) {
            $lines[] = ucfirst($field) . ': ' . ($customer->{$field} ?: '(khali)') . ' → ' . $value;
        }

        return [
            'type'    => 'update_customer',
            'title'   => 'Customer edit karein?',
            'lines'   => $lines,
            'payload' => ['id' => $customer->id] + $changes,
        ];
    }

    protected function prepareUpdateSupplier(array $args): array
    {
        $supplier = $this->r->resolveSupplier((string) ($args['supplier'] ?? ''));
        $changes  = $this->textChanges($args, ['name' => 255, 'phone' => 20, 'address' => 500]);

        if (empty($changes)) {
            throw new \RuntimeException('Kya change karna hai? Naya name, phone ya address batayein.');
        }

        if (isset($changes['name'])
            && Supplier::whereRaw('LOWER(name) = ?', [mb_strtolower($changes['name'])])
                ->where('id', '!=', $supplier->id)
                ->exists()) {
            throw new \RuntimeException('"' . $changes['name'] . '" naam ka doosra vendor pehle se maujood hai.');
        }

        $lines = ['Vendor: ' . $supplier->name];
        foreach ($changes as $field => $value) {
            $lines[] = ucfirst($field) . ': ' . ($supplier->{$field} ?: '(khali)') . ' → ' . $value;
        }

        return [
            'type'    => 'update_supplier',
            'title'   => 'Vendor edit karein?',
            'lines'   => $lines,
            'payload' => ['id' => $supplier->id] + $changes,
        ];
    }

    protected function prepareUpdateProduct(array $args): array
    {
        $product = $this->r->resolveProduct((string) ($args['product'] ?? ''));

        $changes = [];

        $name = $this->r->cleanText($args['name'] ?? null, 255);
        if ($name) {
            if (Product::whereRaw('LOWER(name) = ?', [mb_strtolower($name)])
                ->where('id', '!=', $product->id)
                ->exists()) {
                throw new \RuntimeException('"' . $name . '" naam ka doosra product pehle se maujood hai.');
            }
            $changes['name'] = $name;
        }

        foreach (['selling_price', 'purchase_price', 'min_stock_alert'] as $field) {
            if (array_key_exists($field, $args) && $args[$field] !== null && $args[$field] !== '') {
                $changes[$field] = $this->r->nonNegative($args[$field], ucwords(str_replace('_', ' ', $field)));
            }
        }

        if (empty($changes)) {
            throw new \RuntimeException('Kya change karna hai? Name, selling price, purchase price ya low stock alert batayein.');
        }

        if ($product->isVolume() && (isset($changes['selling_price']) || isset($changes['purchase_price']))) {
            throw new \RuntimeException('"' . $product->name . '" volume product hai; us ki prices variant page se change karein.');
        }

        $lines = ['Product: ' . $product->name];
        foreach ($changes as $field => $value) {
            $old = in_array($field, ['selling_price', 'purchase_price'], true)
                ? $this->r->money((float) $product->{$field})
                : (string) $product->{$field};
            $new = in_array($field, ['selling_price', 'purchase_price'], true)
                ? $this->r->money((float) $value)
                : (string) $value;
            $lines[] = ucwords(str_replace('_', ' ', $field)) . ': ' . $old . ' → ' . $new;
        }

        return [
            'type'    => 'update_product',
            'title'   => 'Product edit karein?',
            'lines'   => $lines,
            'payload' => ['id' => $product->id] + $changes,
        ];
    }

    protected function prepareCancelSale(array $args): array
    {
        $invoice = $this->r->cleanText($args['invoice'] ?? null, 100);
        $reason  = $this->r->cleanText($args['reason'] ?? null, 500);

        if (! $invoice) {
            throw new \RuntimeException('Invoice number batayein.');
        }
        if (! $reason || mb_strlen($reason) < 4) {
            throw new \RuntimeException('Cancellation ki wajah likhein (kam az kam 4 harf).');
        }

        $sale = Sale::where('invoice_number', 'like', '%' . $invoice . '%')->latest('id')->first();
        if (! $sale) {
            throw new \RuntimeException('Invoice "' . $invoice . '" nahi mila.');
        }
        if ($sale->is_cancelled) {
            throw new \RuntimeException('Ye sale pehle hi cancel ho chuki hai.');
        }

        return [
            'type'    => 'cancel_sale',
            'title'   => 'Sale cancel / void karein?',
            'lines'   => [
                'Invoice: ' . $sale->invoice_number,
                'Customer: ' . (optional($sale->customer)->name ?? 'Walk-in'),
                'Total: ' . $this->r->money((float) $sale->total),
                'Paid: ' . $this->r->money((float) $sale->paid_amount),
                'Date: ' . $this->date($sale->sale_date),
                'Reason: ' . $reason,
                'Warning: stock, customer udhaar aur account payment revert honge.',
            ],
            'payload' => [
                'sale_id' => $sale->id,
                'reason'  => $reason,
            ],
        ];
    }

    protected function prepareCancelPurchase(array $args): array
    {
        $number = $this->r->cleanText($args['purchase_number'] ?? null, 100);
        $reason = $this->r->cleanText($args['reason'] ?? null, 500);

        if (! $number) {
            throw new \RuntimeException('Purchase bill number batayein.');
        }
        if (! $reason || mb_strlen($reason) < 4) {
            throw new \RuntimeException('Cancellation ki wajah likhein (kam az kam 4 harf).');
        }

        $purchase = Purchase::where('purchase_number', 'like', '%' . $number . '%')->latest('id')->first();
        if (! $purchase) {
            throw new \RuntimeException('Purchase bill "' . $number . '" nahi mila.');
        }
        if ($purchase->is_cancelled) {
            throw new \RuntimeException('Ye purchase pehle hi cancel ho chuki hai.');
        }

        return [
            'type'    => 'cancel_purchase',
            'title'   => 'Purchase cancel / void karein?',
            'lines'   => [
                'Bill: ' . $purchase->purchase_number,
                'Vendor: ' . (optional($purchase->supplier)->name ?? '-'),
                'Total: ' . $this->r->money((float) $purchase->total_cost),
                'Paid: ' . $this->r->money((float) $purchase->paid_amount),
                'Date: ' . $this->date($purchase->purchase_date),
                'Reason: ' . $reason,
                'Warning: received stock, vendor payable aur account payment revert honge.',
            ],
            'payload' => [
                'purchase_id' => $purchase->id,
                'reason'      => $reason,
            ],
        ];
    }

    protected function prepareDeleteExpense(array $args): array
    {
        $category = $this->r->cleanText($args['category'] ?? null, 255);
        $amount   = $this->r->positiveAmount($args['amount'] ?? null, 'Expense amount');
        $date     = $this->r->cleanText($args['date'] ?? null, 20);
        $reason   = $this->r->cleanText($args['reason'] ?? null, 500);

        if (! $category) {
            throw new \RuntimeException('Expense ki category batayein.');
        }
        if (! $reason || mb_strlen($reason) < 4) {
            throw new \RuntimeException('Delete karne ki wajah likhein (kam az kam 4 harf).');
        }

        $query = Expense::where('category', 'like', '%' . $category . '%');
        if ($date) {
            $query->whereDate('expense_date', $date);
        }

        $expense = $query->latest('expense_date')->latest('id')->take(20)->get()
            ->first(fn ($row) => abs((float) $row->amount - $amount) < 0.005);

        if (! $expense) {
            throw new \RuntimeException('Matching expense nahi mila (' . $category . ', ' . $this->r->money($amount) . ').');
        }

        return [
            'type'    => 'delete_expense',
            'title'   => 'Expense delete karein?',
            'lines'   => [
                'Expense #: ' . $expense->id,
                'Category: ' . $expense->category,
                'Amount: ' . $this->r->money((float) $expense->amount),
                'Account: ' . (optional($expense->account)->name ?? '-'),
                'Date: ' . $this->date($expense->expense_date),
                'Reason: ' . $reason,
                'Warning: amount account me wapas credit hoga aur voucher delete hoga.',
            ],
            'payload' => [
                'expense_id' => $expense->id,
                'reason'     => $reason,
            ],
        ];
    }

    // ---------------------------------------------------------------------
    // Execution (only after the user confirmed)
    // ---------------------------------------------------------------------

    public function execute(string $action, array $payload, User $user): array
    {
        if (in_array($action, self::ADMIN_ONLY, true) && ! $user->isAdmin()) {
            throw new \RuntimeException('Ye kaam sirf admin kar sakta hai.');
        }

        return match ($action) {
            'quick_sale'       => $this->executeQuickSale($payload, $user),
            'quick_purchase'   => $this->executeQuickPurchase($payload, $user),
            'vendor_payment'   => $this->executeVendorPayment($payload, $user),
            'account_transfer' => $this->executeAccountTransfer($payload, $user),
            'stock_transfer'   => $this->executeStockTransfer($payload, $user),
            'create_customer'  => $this->executeCreateCustomer($payload),
            'create_supplier'  => $this->executeCreateSupplier($payload),
            'create_product'   => $this->executeCreateProduct($payload),
            'create_test_products' => $this->executeCreateTestProducts($payload),
            'update_customer'  => $this->executeUpdateCustomer($payload),
            'update_supplier'  => $this->executeUpdateSupplier($payload),
            'update_product'   => $this->executeUpdateProduct($payload),
            'cancel_sale'      => $this->executeCancelSale($payload, $user),
            'cancel_purchase'  => $this->executeCancelPurchase($payload, $user),
            'delete_expense'   => $this->executeDeleteExpense($payload, $user),
        };
    }

    protected function executeQuickSale(array $payload, User $user): array
    {
        return DB::transaction(function () use ($payload, $user) {
            $account = Account::find($payload['account_id'] ?? 0);
            if (! $account) {
                throw new \RuntimeException('Account ab maujood nahi. Dobara kahein.');
            }

            $paid  = (float) ($payload['paid'] ?? 0);
            $total = (float) ($payload['total'] ?? 0);
            $due   = round($total - $paid, 2);
            $customer = ! empty($payload['customer_id'])
                ? Customer::whereKey($payload['customer_id'])->lockForUpdate()->first()
                : null;

            if ($due > 0 && ! $customer) {
                throw new \RuntimeException('Udhaar ke liye customer zaroori hai. Dobara kahein.');
            }

            $invoice = CodeGenerator::next('sales', 'invoice_number', 'INV');
            $shop = Warehouse::getShopWarehouse();
            $warehouseId = $shop?->id ?? Warehouse::value('id');

            if (! $warehouseId) {
                throw new \RuntimeException('Koi warehouse nahi bana. Pehle Warehouse banayein.');
            }

            $paymentStatus = $paid >= $total && $total > 0 ? 'Paid' : ($paid > 0 ? 'Partial' : 'Due');

            $sale = Sale::create([
                'invoice_number' => $invoice,
                'customer_id'    => $customer?->id,
                'warehouse_id'   => $warehouseId,
                'sale_date'      => $payload['sale_date'] ?? now()->toDateString(),
                'subtotal'       => (float) ($payload['subtotal'] ?? $total),
                'discount'       => (float) ($payload['discount'] ?? 0),
                'tax'            => 0,
                'total'          => $total,
                'paid_amount'    => $paid,
                'account_id'     => $paid > 0 ? $account->id : null,
                'payment_method' => $account->name,
                'payment_status' => $paymentStatus,
                'is_held'        => false,
            ]);

            if ($paid > 0) {
                $account->credit($paid);

                FinanceTransaction::create([
                    'voucher_number'   => FinanceTransaction::generateVoucherNumber('payment_in'),
                    'type'             => 'payment_in',
                    'category'         => 'pos_sale',
                    'account_id'       => $account->id,
                    'customer_id'      => $customer?->id,
                    'amount'           => $paid,
                    'payment_method'   => $account->name,
                    'payment_date'     => $payload['sale_date'] ?? now()->toDateString(),
                    'reference_number' => $invoice,
                    'notes'            => 'AI Sale Payment against Invoice #' . $invoice,
                    'user_id'          => $user->id,
                ]);
            }

            foreach ($payload['items'] ?? [] as $line) {
                $product = Product::whereKey($line['product_id'] ?? 0)->lockForUpdate()->first();
                if (! $product) {
                    throw new \RuntimeException('Product ab maujood nahi. Dobara kahein.');
                }

                SaleItem::create([
                    'sale_id'        => $sale->id,
                    'product_id'     => $product->id,
                    'variant_id'     => null,
                    'quantity'       => $line['base_quantity'],
                    'unit'           => $line['unit'],
                    'unit_quantity'  => $line['quantity'],
                    'base_quantity'  => $line['base_quantity'],
                    'price'          => $line['price'],
                    'discount'       => 0,
                    'total'          => $line['total'],
                ]);

                $this->inventory->change($product, -1 * (float) $line['base_quantity'], [
                    'warehouse_id'     => $warehouseId,
                    'type'             => 'Sale',
                    'reference_number' => $invoice,
                    'unit'             => $line['unit'],
                    'reason'           => 'Sale #' . $invoice . ' (AI Assistant)',
                ]);
            }

            if ($customer && $due > 0) {
                $customer->increment('balance', $due);
            }

            AuditLog::record('AI Sale', 'Invoice #' . $invoice . ' created via AI assistant for ' . $this->r->money($total) . '.');

            return [
                'message'     => 'Sale create ho gayi — Invoice #' . $invoice . ', Total ' . $this->r->money($total)
                    . ', Received ' . $this->r->money($paid) . ($due > 0 ? ', Udhaar ' . $this->r->money($due) : '') . '.',
                'print_url'   => route('admin.sales.invoice', $sale),
                'print_label' => 'Sale invoice print karein',
            ];
        });
    }

    protected function executeQuickPurchase(array $payload, User $user): array
    {
        return DB::transaction(function () use ($payload, $user) {
            $supplier = Supplier::whereKey($payload['supplier_id'] ?? 0)->lockForUpdate()->first();
            if (! $supplier) {
                throw new \RuntimeException('Vendor ab maujood nahi. Dobara kahein.');
            }

            $total = (float) ($payload['total'] ?? 0);
            $paid  = (float) ($payload['paid'] ?? 0);
            $due   = round($total - $paid, 2);

            $account = null;
            if ($paid > 0) {
                $account = Account::find($payload['account_id'] ?? 0);
                if (! $account) {
                    throw new \RuntimeException('Account ab maujood nahi. Dobara kahein.');
                }
            }

            $paymentStatus = $paid >= $total && $total > 0 ? 'Paid' : ($paid > 0 ? 'Partial' : 'Due');
            $number = CodeGenerator::next('purchases', 'purchase_number', 'PUR');
            $shop = Warehouse::getShopWarehouse();

            $purchase = Purchase::create([
                'purchase_number'     => $number,
                'supplier_invoice_no' => $payload['supplier_invoice_no'] ?? null,
                'supplier_id'         => $supplier->id,
                'warehouse_id'        => $shop?->id ?? Warehouse::value('id'),
                'purchase_date'       => $payload['purchase_date'] ?? now()->toDateString(),
                'status'              => PurchaseTransitService::STATUS_AWAITING_DISPATCH,
                'total_cost'          => $total,
                'discount'            => (float) ($payload['discount'] ?? 0),
                'paid_amount'         => $paid,
                'account_id'          => $account?->id,
                'payment_status'      => $paymentStatus,
            ]);

            foreach ($payload['items'] ?? [] as $line) {
                $product = Product::whereKey($line['product_id'] ?? 0)->lockForUpdate()->first();
                if (! $product) {
                    throw new \RuntimeException('Product ab maujood nahi. Dobara kahein.');
                }

                PurchaseItem::create([
                    'purchase_id'       => $purchase->id,
                    'product_id'        => $product->id,
                    'variant_id'        => null,
                    'quantity'          => $line['base_quantity'],
                    'unit'              => $line['unit'],
                    'unit_quantity'     => $line['quantity'],
                    'base_quantity'     => $line['base_quantity'],
                    'received_quantity' => 0,
                    'cost_price'        => $line['price'],
                ]);
            }

            if ($paid > 0 && $account) {
                $account->debit($paid);

                FinanceTransaction::create([
                    'voucher_number'   => FinanceTransaction::generateVoucherNumber('payment_out'),
                    'type'             => 'payment_out',
                    'category'         => 'supplier_payment',
                    'account_id'       => $account->id,
                    'supplier_id'      => $supplier->id,
                    'amount'           => $paid,
                    'payment_method'   => $account->name,
                    'payment_date'     => $payload['purchase_date'] ?? now()->toDateString(),
                    'reference_number' => $number,
                    'notes'            => 'AI Purchase payment against Bill #' . $number,
                    'user_id'          => $user->id,
                ]);
            }

            if ($due > 0) {
                $supplier->increment('balance', $due);
            }

            AuditLog::record('AI Purchase', 'Bill #' . $number . ' created via AI assistant for ' . $this->r->money($total) . '.');

            return [
                'message'     => 'Purchase bill create ho gayi — #' . $number . ', Total ' . $this->r->money($total)
                    . ', Paid ' . $this->r->money($paid) . ', Payable ' . $this->r->money($due)
                    . '. Stock GRN receive karne par aayega.',
                'print_url'   => route('admin.purchases.show', $purchase),
                'print_label' => 'Purchase bill kholain',
            ];
        });
    }

    protected function executeVendorPayment(array $payload, User $user): array
    {
        return DB::transaction(function () use ($payload, $user) {
            $supplier = Supplier::whereKey($payload['supplier_id'] ?? 0)->lockForUpdate()->first();
            $account  = Account::whereKey($payload['account_id'] ?? 0)->lockForUpdate()->first();

            if (! $supplier || ! $account) {
                throw new \RuntimeException('Vendor ya account ab maujood nahi. Dobara kahein.');
            }

            $amount = (float) ($payload['amount'] ?? 0);
            if ($amount <= 0) {
                throw new \RuntimeException('Amount ghalat hai. Dobara kahein.');
            }

            $supplier->payments()->create([
                'amount'           => $amount,
                'account_id'       => $account->id,
                'payment_method'   => $account->name,
                'payment_date'     => $payload['payment_date'] ?? now()->toDateString(),
                'notes'            => $payload['note'] ?? null,
                'paymentable_type' => Supplier::class,
                'paymentable_id'   => $supplier->id,
            ]);

            $supplier->decrement('balance', $amount);
            $account->debit($amount);

            $transaction = FinanceTransaction::create([
                'voucher_number'   => FinanceTransaction::generateVoucherNumber('payment_out'),
                'type'             => 'payment_out',
                'category'         => 'supplier_payment',
                'account_id'       => $account->id,
                'supplier_id'      => $supplier->id,
                'amount'           => $amount,
                'payment_method'   => $account->name,
                'payment_date'     => $payload['payment_date'] ?? now()->toDateString(),
                'reference_number' => 'PAY-SUPP-' . $supplier->id,
                'notes'            => 'Supplier Payment (AI): ' . $supplier->name . (! empty($payload['note']) ? ' - ' . $payload['note'] : ''),
                'user_id'          => $user->id,
            ]);

            AuditLog::record('AI Supplier Payment', 'Vendor: ' . $supplier->name . ', Amount: ' . $this->r->money($amount) . ', Account: ' . $account->name);

            return [
                'message'     => 'Vendor payment ho gayi — ' . $this->r->money($amount) . ' to ' . $supplier->name
                    . ' from ' . $account->name . '. Naya payable: ' . $this->r->money((float) $supplier->fresh()->balance)
                    . ' • Voucher #' . $transaction->voucher_number,
                'print_url'   => route('admin.finance.voucher', $transaction),
                'print_label' => 'Payment voucher print karein',
            ];
        });
    }

    protected function executeAccountTransfer(array $payload, User $user): array
    {
        return DB::transaction(function () use ($payload, $user) {
            $from = Account::whereKey($payload['from_account_id'] ?? 0)->lockForUpdate()->first();
            $to   = Account::whereKey($payload['to_account_id'] ?? 0)->lockForUpdate()->first();

            if (! $from || ! $to) {
                throw new \RuntimeException('Account ab maujood nahi. Dobara kahein.');
            }
            if ((int) $from->id === (int) $to->id) {
                throw new \RuntimeException('From aur To account alag hone chahiye.');
            }

            $amount = (float) ($payload['amount'] ?? 0);
            if ($amount <= 0) {
                throw new \RuntimeException('Amount ghalat hai. Dobara kahein.');
            }

            $transaction = FinanceTransaction::create([
                'voucher_number'   => FinanceTransaction::generateVoucherNumber('transfer'),
                'type'             => 'transfer',
                'category'         => 'transfer',
                'account_id'       => $from->id,
                'to_account_id'    => $to->id,
                'amount'           => $amount,
                'payment_method'   => 'Internal Transfer',
                'payment_date'     => $payload['payment_date'] ?? now()->toDateString(),
                'notes'            => $payload['note'] ?? null,
                'user_id'          => $user->id,
            ]);

            $from->debit($amount);
            $to->credit($amount);

            AuditLog::record('AI Fund Transfer', 'Transfer #' . $transaction->voucher_number . ' of ' . $this->r->money($amount) . ' from ' . $from->name . ' to ' . $to->name);

            return [
                'message'     => 'Transfer ho gaya — ' . $this->r->money($amount) . ' from ' . $from->name . ' to ' . $to->name
                    . ' • Voucher #' . $transaction->voucher_number,
                'print_url'   => route('admin.finance.voucher', $transaction),
                'print_label' => 'Transfer voucher print karein',
            ];
        });
    }

    protected function executeStockTransfer(array $payload, User $user): array
    {
        return DB::transaction(function () use ($payload) {
            $product = Product::whereKey($payload['product_id'] ?? 0)->lockForUpdate()->first();
            $from    = Warehouse::find($payload['from_warehouse'] ?? 0);
            $to      = Warehouse::find($payload['to_warehouse'] ?? 0);

            if (! $product || ! $from || ! $to) {
                throw new \RuntimeException('Product ya warehouse ab maujood nahi. Dobara kahein.');
            }

            $quantity = (float) ($payload['quantity'] ?? 0);
            if ($quantity <= 0) {
                throw new \RuntimeException('Quantity ghalat hai. Dobara kahein.');
            }

            $fromStock = WarehouseStock::where('warehouse_id', $from->id)
                ->where('product_id', $product->id)
                ->where('variant_id', 0)
                ->lockForUpdate()
                ->first();

            if (! $fromStock || (float) $fromStock->quantity + 0.00001 < $quantity) {
                throw new \RuntimeException('Source warehouse me stock kam hai. Dobara check karein.');
            }

            $fromStock->decrement('quantity', $quantity);

            $toStock = WarehouseStock::firstOrCreate(
                ['warehouse_id' => $to->id, 'product_id' => $product->id, 'variant_id' => 0],
                ['quantity' => 0]
            );
            $toStock->increment('quantity', $quantity);

            $unit = $payload['unit'] ?? ($product->unit ?: 'pc');

            StockAdjustment::create([
                'product_id'      => $product->id,
                'warehouse_id'    => $from->id,
                'type'            => 'Transfer',
                'quantity_change' => -$quantity,
                'unit'            => $unit,
                'reason'          => 'Transferred to ' . $to->name . ' (AI Assistant)',
            ]);

            StockAdjustment::create([
                'product_id'      => $product->id,
                'warehouse_id'    => $to->id,
                'type'            => 'Transfer',
                'quantity_change' => $quantity,
                'unit'            => $unit,
                'reason'          => 'Received from ' . $from->name . ' (AI Assistant)',
            ]);

            AuditLog::record('AI Stock Transfer', $product->name . ': ' . $this->r->qty($quantity) . ' ' . $unit . ' from ' . $from->name . ' to ' . $to->name);

            return [
                'message' => 'Stock transfer ho gaya — ' . $product->name . ': ' . $this->r->qty($quantity) . ' ' . $unit
                    . ' from ' . $from->name . ' to ' . $to->name . '.',
            ];
        });
    }

    protected function executeCreateCustomer(array $payload): array
    {
        return DB::transaction(function () use ($payload) {
            $customer = Customer::create([
                'name'           => $payload['name'],
                'phone'          => $payload['phone'] ?? null,
                'address'        => $payload['address'] ?? null,
                'balance'        => 0,
                'credit_allowed' => true,
                'credit_limit'   => 0,
            ]);

            AuditLog::record('AI Customer Created', 'Customer: ' . $customer->name);

            return [
                'message'   => 'Customer ban gaya — ' . $customer->name . ' (ID #' . $customer->id . ').',
                'print_url' => route('admin.customers.show', $customer),
                'print_label' => 'Customer kholain',
            ];
        });
    }

    protected function executeCreateSupplier(array $payload): array
    {
        return DB::transaction(function () use ($payload) {
            $supplier = Supplier::create([
                'name'    => $payload['name'],
                'phone'   => $payload['phone'] ?? null,
                'address' => $payload['address'] ?? null,
                'balance' => 0,
            ]);

            AuditLog::record('AI Vendor Created', 'Vendor: ' . $supplier->name);

            return [
                'message'   => 'Vendor ban gaya — ' . $supplier->name . ' (ID #' . $supplier->id . ').',
                'print_url' => route('admin.suppliers.show', $supplier),
                'print_label' => 'Vendor kholain',
            ];
        });
    }

    protected function executeCreateProduct(array $payload): array
    {
        return DB::transaction(function () use ($payload) {
            $product = $this->createProductRecord($payload);

            $quantity = (float) ($payload['quantity'] ?? 0);
            if ($quantity > 0) {
                $shop = Warehouse::getShopWarehouse();
                if (! $shop) {
                    throw new \RuntimeException('Shop warehouse nahi mila. Pehle Warehouse banayein.');
                }

                $this->inventory->change($product, $quantity, [
                    'warehouse_id' => $shop->id,
                    'type'         => 'Initial Stock',
                    'unit'         => $product->unit ?: 'pc',
                    'reason'       => 'Initial Stock recorded via AI Assistant',
                ]);
            }

            AuditLog::record('AI Product Created', 'Product: ' . $product->name . ', Opening: ' . $this->r->qty($quantity));

            return [
                'message'   => 'Product ban gaya — ' . $product->name . ' (' . $this->r->money((float) $product->selling_price) . ').',
                'print_url' => route('admin.products.show', $product),
                'print_label' => 'Product kholain',
            ];
        });
    }

    protected function executeCreateTestProducts(array $payload): array
    {
        return DB::transaction(function () use ($payload) {
            $created = [];
            foreach ($payload['products'] as $product) {
                $createdProduct = $this->createProductRecord($product);
                $created[] = $createdProduct;
                AuditLog::record('AI Product Created', 'Product: ' . $createdProduct->name . ', Opening: 0');
            }

            return ['message' => count($created) . ' test products ban gaye: ' . implode(', ', array_map(
                fn ($product) => $product->name,
                $created
            )) . '.'];
        });
    }

    protected function createProductRecord(array $payload): Product
    {
        $product = Product::create([
            'name'              => $payload['name'],
            'product_type'      => 'normal',
            'barcode'           => CodeGenerator::next('products', 'barcode', 'ACP'),
            'unit'              => $payload['unit'] ?? 'pc',
            'conversion_factor' => 1,
            'purchase_price'    => (float) ($payload['purchase_price'] ?? 0),
            'selling_price'     => (float) ($payload['selling_price'] ?? 0),
            'quantity'          => 0,
            'min_stock_alert'   => (float) ($payload['min_stock_alert'] ?? 0),
        ]);

        return $product;
    }

    protected function executeUpdateCustomer(array $payload): array
    {
        return DB::transaction(function () use ($payload) {
            $customer = Customer::whereKey($payload['id'] ?? 0)->lockForUpdate()->first();
            if (! $customer) {
                throw new \RuntimeException('Customer ab maujood nahi. Dobara kahein.');
            }

            $fields = array_intersect_key($payload, array_flip(['name', 'phone', 'address']));
            $customer->update($fields);

            AuditLog::record('AI Customer Updated', 'Customer #' . $customer->id . ' updated: ' . implode(', ', array_keys($fields)));

            return [
                'message'   => 'Customer update ho gaya — ' . $customer->name . '.',
                'print_url' => route('admin.customers.show', $customer),
                'print_label' => 'Customer kholain',
            ];
        });
    }

    protected function executeUpdateSupplier(array $payload): array
    {
        return DB::transaction(function () use ($payload) {
            $supplier = Supplier::whereKey($payload['id'] ?? 0)->lockForUpdate()->first();
            if (! $supplier) {
                throw new \RuntimeException('Vendor ab maujood nahi. Dobara kahein.');
            }

            $fields = array_intersect_key($payload, array_flip(['name', 'phone', 'address']));
            $supplier->update($fields);

            AuditLog::record('AI Vendor Updated', 'Vendor #' . $supplier->id . ' updated: ' . implode(', ', array_keys($fields)));

            return [
                'message'   => 'Vendor update ho gaya — ' . $supplier->name . '.',
                'print_url' => route('admin.suppliers.show', $supplier),
                'print_label' => 'Vendor kholain',
            ];
        });
    }

    protected function executeUpdateProduct(array $payload): array
    {
        return DB::transaction(function () use ($payload) {
            $product = Product::whereKey($payload['id'] ?? 0)->lockForUpdate()->first();
            if (! $product) {
                throw new \RuntimeException('Product ab maujood nahi. Dobara kahein.');
            }

            $fields = array_intersect_key($payload, array_flip(['name', 'selling_price', 'purchase_price', 'min_stock_alert']));
            $product->update($fields);

            AuditLog::record('AI Product Updated', 'Product #' . $product->id . ' updated: ' . implode(', ', array_keys($fields)));

            return [
                'message'   => 'Product update ho gaya — ' . $product->name . '.',
                'print_url' => route('admin.products.show', $product),
                'print_label' => 'Product kholain',
            ];
        });
    }

    protected function executeCancelSale(array $payload, User $user): array
    {
        return DB::transaction(function () use ($payload, $user) {
            $sale = Sale::whereKey($payload['sale_id'] ?? 0)->lockForUpdate()->first();
            if (! $sale) {
                throw new \RuntimeException('Sale ab maujood nahi. Dobara kahein.');
            }
            if ($sale->is_cancelled) {
                throw new \RuntimeException('Ye sale pehle hi cancel ho chuki hai.');
            }

            $reason = (string) ($payload['reason'] ?? 'AI Assistant cancellation');

            if ($sale->account_id && (float) $sale->paid_amount > 0) {
                $account = Account::find($sale->account_id);
                if ($account) {
                    $account->debit((float) $sale->paid_amount);
                }
                FinanceTransaction::where('reference_number', $sale->invoice_number)->delete();
            }

            $due = (float) $sale->total - (float) $sale->paid_amount;
            if ($sale->customer_id && $due > 0) {
                $customer = Customer::find($sale->customer_id);
                if ($customer) {
                    $customer->decrement('balance', $due);
                }
            }

            foreach ($sale->items as $item) {
                $product = Product::find($item->product_id);
                if ($product) {
                    $this->inventory->change($product, (float) $item->quantity, [
                        'warehouse_id'   => $sale->warehouse_id,
                        'type'           => 'Sale Return',
                        'reference_number' => $sale->invoice_number,
                        'unit'           => $item->unit ?: ($product->unit ?: 'pc'),
                        'allow_negative' => true,
                        'reason'         => 'Sale #' . $sale->invoice_number . ' Cancelled (AI): ' . $reason,
                    ]);
                }
            }

            $sale->update([
                'is_cancelled'        => true,
                'payment_status'      => 'Cancelled',
                'cancelled_at'        => now(),
                'cancelled_by'        => $user->id,
                'cancellation_reason' => $reason,
            ]);

            AuditLog::record('AI Sale Cancelled', 'Invoice #' . $sale->invoice_number . ' voided via AI. Reason: ' . $reason);

            return [
                'message' => 'Sale #' . $sale->invoice_number . ' cancel ho gayi. Stock, udhaar aur account revert ho gaye.',
            ];
        });
    }

    protected function executeCancelPurchase(array $payload, User $user): array
    {
        return DB::transaction(function () use ($payload, $user) {
            $purchase = Purchase::whereKey($payload['purchase_id'] ?? 0)->lockForUpdate()->first();
            if (! $purchase) {
                throw new \RuntimeException('Purchase ab maujood nahi. Dobara kahein.');
            }
            if ($purchase->is_cancelled) {
                throw new \RuntimeException('Ye purchase pehle hi cancel ho chuki hai.');
            }

            $reason = (string) ($payload['reason'] ?? 'AI Assistant cancellation');

            if ($purchase->account_id && (float) $purchase->paid_amount > 0) {
                $account = Account::find($purchase->account_id);
                if ($account) {
                    $account->credit((float) $purchase->paid_amount);
                }
                FinanceTransaction::where('reference_number', $purchase->purchase_number)->delete();
            }

            $due = (float) $purchase->total_cost - (float) $purchase->paid_amount;
            if ($due > 0 && $purchase->supplier_id) {
                $supplier = Supplier::find($purchase->supplier_id);
                if ($supplier) {
                    $supplier->decrement('balance', $due);
                }
            }

            foreach ($purchase->items as $item) {
                $received = (float) $item->received_quantity;
                if ($received <= 0) {
                    continue;
                }

                $product = Product::find($item->product_id);
                if ($product) {
                    $this->inventory->change($product, -$received, [
                        'warehouse_id'   => $purchase->warehouse_id,
                        'type'           => 'Purchase Return',
                        'reference_number' => $purchase->purchase_number,
                        'unit'           => $item->unit ?: ($product->unit ?: 'pc'),
                        'allow_negative' => true,
                        'reason'         => 'Purchase #' . $purchase->purchase_number . ' Cancelled (AI): ' . $reason,
                    ]);
                }
            }

            $purchase->update([
                'is_cancelled'        => true,
                'status'              => PurchaseTransitService::STATUS_CANCELLED,
                'payment_status'      => 'Cancelled',
                'cancelled_at'        => now(),
                'cancelled_by'        => $user->id,
                'cancellation_reason' => $reason,
            ]);

            AuditLog::record('AI Purchase Cancelled', 'Bill #' . $purchase->purchase_number . ' voided via AI. Reason: ' . $reason);

            return [
                'message' => 'Purchase #' . $purchase->purchase_number . ' cancel ho gayi. Received stock, payable aur account revert ho gaye.',
            ];
        });
    }

    protected function executeDeleteExpense(array $payload, User $user): array
    {
        return DB::transaction(function () use ($payload, $user) {
            $expense = Expense::whereKey($payload['expense_id'] ?? 0)->lockForUpdate()->first();
            if (! $expense) {
                throw new \RuntimeException('Expense ab maujood nahi. Dobara kahein.');
            }

            $reason = (string) ($payload['reason'] ?? 'AI Assistant deletion');

            if ($expense->account_id && (float) $expense->amount > 0) {
                $account = Account::find($expense->account_id);
                if ($account) {
                    $account->credit((float) $expense->amount);
                }
                FinanceTransaction::where('reference_number', 'EXP-' . $expense->id)->delete();
            }

            $summary = $expense->category . ' ' . $this->r->money((float) $expense->amount);
            $expense->delete();

            AuditLog::record('AI Expense Deleted', $summary . ' deleted via AI. Reason: ' . $reason);

            return [
                'message' => 'Expense delete ho gaya — ' . $summary . '. Amount account me wapas credit ho gaya.',
            ];
        });
    }

    // ---------------------------------------------------------------------
    // Line building
    // ---------------------------------------------------------------------

    protected function saleLines(array $rows): array
    {
        if (! is_array($rows) || empty($rows)) {
            throw new \RuntimeException('Kam az kam ek product batayein.');
        }
        if (count($rows) > 20) {
            throw new \RuntimeException('Ek sale me 20 se zyada items nahi ho sakte.');
        }

        $lines = [];
        $subtotal = 0.0;

        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }

            $product = $this->r->resolveProduct((string) ($row['product'] ?? ''));

            if ($product->isVolume()) {
                throw new \RuntimeException('"' . $product->name . '" volume product hai; us ki sale POS page se karein.');
            }

            $quantity = $this->r->positiveAmount($row['quantity'] ?? null, 'Quantity');
            [$unit, $baseQty, $isSubUnit] = $this->resolveUnit($product, $row['unit'] ?? null, $quantity);

            if ((float) $product->quantity + 0.00001 < $baseQty) {
                throw new \RuntimeException('Stock kam hai: "' . $product->name . '" me sirf '
                    . $this->r->qty((float) $product->quantity) . ' ' . ($product->unit ?: 'pc') . ' maujood hai.');
            }

            if (isset($row['price']) && $row['price'] !== null && $row['price'] !== '') {
                $price = $this->r->nonNegative($row['price'], 'Selling price');
            } else {
                $price = $isSubUnit && (float) $product->sub_unit_price > 0
                    ? (float) $product->sub_unit_price
                    : (float) $product->selling_price;
            }

            $lineTotal = round($price * $quantity, 2);
            $subtotal += $lineTotal;

            $lines[] = [
                'product_id'    => $product->id,
                'name'          => $product->name,
                'quantity'      => $quantity,
                'unit'          => $unit,
                'price'         => $price,
                'base_quantity' => round($baseQty, 2),
                'total'         => $lineTotal,
            ];
        }

        if (empty($lines)) {
            throw new \RuntimeException('Kam az kam ek sahi product batayein.');
        }

        return ['lines' => $lines, 'subtotal' => round($subtotal, 2)];
    }

    protected function purchaseLines(array $rows): array
    {
        if (! is_array($rows) || empty($rows)) {
            throw new \RuntimeException('Kam az kam ek product batayein.');
        }
        if (count($rows) > 20) {
            throw new \RuntimeException('Ek purchase me 20 se zyada items nahi ho sakte.');
        }

        $lines = [];
        $subtotal = 0.0;

        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }

            $product = $this->r->resolveProduct((string) ($row['product'] ?? ''));

            if ($product->isVolume()) {
                throw new \RuntimeException('"' . $product->name . '" volume product hai; us ki purchase manual page se karein.');
            }

            $quantity = $this->r->positiveAmount($row['quantity'] ?? null, 'Quantity');
            [$unit, $baseQty, $isSubUnit] = $this->resolveUnit($product, $row['unit'] ?? null, $quantity);

            if (isset($row['cost_price']) && $row['cost_price'] !== null && $row['cost_price'] !== '') {
                $price = $this->r->nonNegative($row['cost_price'], 'Purchase cost');
            } else {
                $price = $isSubUnit && (float) $product->sub_unit_purchase_price > 0
                    ? (float) $product->sub_unit_purchase_price
                    : $product->lastPurchaseCostPerUnit();
            }

            $lineTotal = round($price * $quantity, 2);
            $subtotal += $lineTotal;

            $lines[] = [
                'product_id'    => $product->id,
                'name'          => $product->name,
                'quantity'      => $quantity,
                'unit'          => $unit,
                'price'         => $price,
                'base_quantity' => round($baseQty, 2),
                'total'         => $lineTotal,
            ];
        }

        if (empty($lines)) {
            throw new \RuntimeException('Kam az kam ek sahi product batayein.');
        }

        return ['lines' => $lines, 'subtotal' => round($subtotal, 2)];
    }

    /**
     * @return array{0:string,1:float,2:bool}
     */
    protected function resolveUnit(Product $product, $requested, float $quantity): array
    {
        $baseUnit = mb_strtolower($product->unit ?: 'pc');
        $subUnit  = $product->sub_unit ? mb_strtolower($product->sub_unit) : null;

        $unit = mb_strtolower((string) $this->r->cleanText($requested, 20) ?: $baseUnit);

        if ($unit !== $baseUnit && $unit !== $subUnit) {
            throw new \RuntimeException('"' . $product->name . '" ki unit "' . $unit . '" nahi hai. '
                . 'Use ' . $baseUnit . ($subUnit ? ' ya ' . $subUnit : '') . '.');
        }

        $isSubUnit = $subUnit && $unit === $subUnit && (float) $product->conversion_factor > 0;
        $baseQty   = $isSubUnit ? $quantity * (float) $product->conversion_factor : $quantity;

        return [$unit, $baseQty, (bool) $isSubUnit];
    }

    protected function describeSaleLines(array $lines): array
    {
        $out = [];
        foreach ($lines as $line) {
            $out[] = $line['name'] . ': ' . $this->r->qty($line['quantity']) . ' ' . $line['unit']
                . ' × ' . $this->r->money($line['price']) . ' = ' . $this->r->money($line['total']);
        }

        return $out;
    }

    protected function describePurchaseLines(array $lines): array
    {
        $out = [];
        foreach ($lines as $line) {
            $out[] = $line['name'] . ': ' . $this->r->qty($line['quantity']) . ' ' . $line['unit']
                . ' @ ' . $this->r->money($line['price']) . ' = ' . $this->r->money($line['total']);
        }

        return $out;
    }

    protected function textChanges(array $args, array $maxLengths): array
    {
        $changes = [];

        foreach ($maxLengths as $field => $max) {
            if (! array_key_exists($field, $args)) {
                continue;
            }

            $value = $this->r->cleanText($args[$field], $max);
            if ($value !== null) {
                $changes[$field] = $value;
            }
        }

        return $changes;
    }

    protected function date($value): string
    {
        if (empty($value)) {
            return '-';
        }

        try {
            return \Carbon\Carbon::parse($value)->format('d M Y');
        } catch (\Throwable $e) {
            return (string) $value;
        }
    }

    protected function enforceLimit(string $action, float $amount): void
    {
        $limit = $this->permissions->actionMaxAmount($action);
        if ($limit !== null && $amount > $limit) {
            throw new \RuntimeException('AI limit exceeded: is kaam ke liye max ' . $this->r->money($limit) . ' ki ijazat hai.');
        }
    }
}
