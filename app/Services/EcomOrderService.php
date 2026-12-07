<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Customer;
use App\Models\EcomCoupon;
use App\Models\EcomCustomer;
use App\Models\EcomOrder;
use App\Models\EcomOrderItem;
use App\Models\FinanceTransaction;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\Setting;
use App\Models\Warehouse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class EcomOrderService
{
    public function __construct(
        protected InventoryService $inventory,
        protected StorefrontService $store
    ) {
    }

    public function reservationPolicy(): string
    {
        return (string) Setting::getValue('ecom_stock_reservation', 'order') === 'confirm' ? 'confirm' : 'order';
    }

    /**
     * Place a website order. Stock is validated with row locks inside the
     * transaction and reserved immediately when the policy is "order".
     */
    public function place(array $data, array $lines, array $totals, ?EcomCustomer $account = null): EcomOrder
    {
        $order = DB::transaction(function () use ($data, $lines, $totals, $account) {
            $this->assertAvailability($lines);

            $customer = $this->findOrCreateCustomer($data);

            $order = EcomOrder::create([
                'order_number' => EcomOrder::generateNumber(),
                'ecom_customer_id' => $account?->id,
                'customer_id' => $customer?->id,
                'customer_name' => $data['name'],
                'phone' => $data['phone'],
                'email' => $data['email'] ?? null,
                'city' => $data['city'],
                'address' => $data['address'],
                'notes' => $data['notes'] ?? null,
                'subtotal' => $totals['subtotal'],
                'discount' => $totals['discount'],
                'shipping' => $totals['shipping'],
                'total' => $totals['total'],
                'coupon_code' => $totals['coupon']['code'] ?? null,
                'payment_method' => $data['payment_method'],
                'payment_status' => $data['payment_method'] === 'Online Payment' ? 'pending' : ($data['payment_method'] === 'Bank Transfer' ? 'pending' : 'unpaid'),
                'status' => 'pending',
            ]);

            foreach ($lines as $line) {
                EcomOrderItem::create([
                    'ecom_order_id' => $order->id,
                    'product_id' => $line['product_id'],
                    'variant_id' => $line['variant_id'],
                    'product_name' => $line['name'],
                    'variant_name' => $line['variant_name'] ?? null,
                    'sku' => $line['sku'] ?? null,
                    'item_type' => $line['mode'],
                    'unit' => $line['unit'],
                    'unit_quantity' => $line['quantity'],
                    'base_quantity' => $line['base_quantity'],
                    'unit_price' => $line['unit_price'],
                    'discount' => 0,
                    'total' => round($line['unit_price'] * $line['quantity'], 2),
                    'set_size' => $line['set_size'] ?? null,
                ]);
            }

            if (!empty($totals['coupon']['code'])) {
                EcomCoupon::where('code', $totals['coupon']['code'])->increment('used_count');
            }

            if ($this->reservationPolicy() === 'order') {
                $this->createSaleAndReserve($order);
            }

            return $order->fresh(['items']);
        });

        return $order;
    }

    public function confirm(EcomOrder $order): EcomOrder
    {
        if (in_array($order->status, ['cancelled', 'returned'], true)) {
            throw new \RuntimeException('A cancelled or returned order cannot be confirmed.');
        }

        DB::transaction(function () use ($order) {
            $order->refresh();
            if (!$order->sale_id) {
                $this->createSaleAndReserve($order);
            }
            $order->update([
                'status' => $order->status === 'pending' ? 'confirmed' : $order->status,
                'confirmed_at' => $order->confirmed_at ?: now(),
            ]);
        });

        return $order->fresh(['items']);
    }

    public function updateStatus(EcomOrder $order, string $status, ?string $reason = null): EcomOrder
    {
        if (!array_key_exists($status, EcomOrder::STATUSES)) {
            throw new \RuntimeException('Unknown order status.');
        }

        if (in_array($status, ['cancelled', 'returned'], true)) {
            $this->releaseStock($order, $status, $reason);

            return $order->fresh(['items']);
        }

        DB::transaction(function () use ($order, $status) {
            $order->refresh();
            if (!$order->sale_id && $status !== 'pending') {
                $this->createSaleAndReserve($order);
            }
            $order->update([
                'status' => $status,
                'confirmed_at' => $order->confirmed_at ?: ($status === 'confirmed' ? now() : $order->confirmed_at),
            ]);
        });

        return $order->fresh(['items']);
    }

    /**
     * Create the mirrored Sale row in the existing sales module and deduct
     * stock through the shared inventory ledger. Idempotent.
     */
    public function createSaleAndReserve(EcomOrder $order): Sale
    {
        if ($order->sale_id) {
            return Sale::findOrFail($order->sale_id);
        }

        $order->loadMissing('items');
        $shop = Warehouse::getShopWarehouse();
        $warehouseId = $shop?->id;

        $paid = $order->payment_status === 'paid';
        $account = null;
        if ($paid) {
            $account = Account::where('is_active', true)->first() ?? Account::first();
        }

        $sale = Sale::create([
            'invoice_number' => $order->order_number,
            'channel' => 'website',
            'ecom_order_id' => $order->id,
            'website_reference' => $order->order_number,
            'customer_id' => $order->customer_id,
            'warehouse_id' => $warehouseId,
            'sale_date' => now()->toDateString(),
            'subtotal' => $order->subtotal,
            'discount' => $order->discount,
            'tax' => 0,
            'total' => $order->total,
            'paid_amount' => $paid ? $order->total : 0,
            'account_id' => $account?->id,
            'payment_method' => $order->payment_method,
            'payment_status' => $paid ? 'Paid' : 'Due',
            'is_held' => false,
        ]);

        foreach ($order->items as $item) {
            $product = Product::whereKey($item->product_id)->lockForUpdate()->first();
            if (!$product) {
                throw new \RuntimeException("Product no longer exists: {$item->product_name}.");
            }

            $variant = null;
            if ($item->variant_id) {
                $variant = ProductVariant::whereKey($item->variant_id)->lockForUpdate()->first();
                if (!$variant) {
                    throw new \RuntimeException("Selected volume is no longer available for {$item->product_name}.");
                }
                $available = (float) $variant->quantity;
            } else {
                $available = (float) $product->quantity;
            }

            if ($available + 0.00001 < (float) $item->base_quantity) {
                throw new \RuntimeException("Insufficient stock for {$item->product_name}. Available: {$available}, required: {$item->base_quantity}.");
            }

            SaleItem::create([
                'sale_id' => $sale->id,
                'product_id' => $product->id,
                'variant_id' => $variant?->id,
                'quantity' => $item->base_quantity,
                'unit' => $item->unit,
                'unit_quantity' => $item->unit_quantity,
                'base_quantity' => $item->base_quantity,
                'price' => $item->unit_price,
                'discount' => 0,
                'total' => $item->total,
            ]);

            $this->inventory->change($product, -1 * (float) $item->base_quantity, [
                'warehouse_id' => $warehouseId,
                'variant_id' => $variant?->id,
                'type' => 'Website Sale',
                'reference_number' => $order->order_number,
                'unit' => $item->unit,
                'reason' => 'Website order #' . $order->order_number . ' (' . $item->item_type . ')',
            ]);
        }

        if ($paid && $account) {
            $account->credit((float) $order->total);
            FinanceTransaction::create([
                'voucher_number' => FinanceTransaction::generateVoucherNumber('payment_in'),
                'type' => 'payment_in',
                'category' => 'website_sale',
                'account_id' => $account->id,
                'customer_id' => $order->customer_id,
                'amount' => (float) $order->total,
                'payment_method' => $account->name,
                'payment_date' => now()->toDateString(),
                'reference_number' => $order->order_number,
                'notes' => 'Website order payment received #' . $order->order_number,
                'user_id' => Auth::id(),
            ]);
        }

        if (!$paid && $order->customer_id) {
            $due = (float) $order->total;
            if ($due > 0) {
                Customer::whereKey($order->customer_id)->increment('balance', $due);
            }
        }

        $order->update([
            'sale_id' => $sale->id,
            'stock_reserved' => true,
            'reserved_at' => $order->reserved_at ?: now(),
        ]);

        return $sale;
    }

    /**
     * Release reserved stock and reverse the mirrored sale. Safe to call
     * more than once; skips restoration if the sale was already cancelled
     * from the management software.
     */
    public function releaseStock(EcomOrder $order, string $status, ?string $reason = null): void
    {
        DB::transaction(function () use ($order, $status, $reason) {
            $order->refresh();
            $order->loadMissing('items');
            $sale = $order->sale_id ? Sale::find($order->sale_id) : null;

            $alreadyReversed = $sale && $sale->is_cancelled;
            $restored = false;

            if ($order->stock_reserved && !$alreadyReversed) {
                $warehouseId = $sale?->warehouse_id ?: Warehouse::getShopWarehouse()?->id;

                foreach ($order->items as $item) {
                    $product = Product::whereKey($item->product_id)->lockForUpdate()->first();
                    if (!$product) {
                        continue;
                    }

                    $variant = $item->variant_id
                        ? ProductVariant::whereKey($item->variant_id)->lockForUpdate()->first()
                        : null;

                    $this->inventory->change($product, (float) $item->base_quantity, [
                        'warehouse_id' => $warehouseId,
                        'variant_id' => $variant?->id,
                        'type' => $status === 'returned' ? 'Website Return' : 'Website Order Cancelled',
                        'reference_number' => $order->order_number,
                        'unit' => $item->unit,
                        'allow_negative' => true,
                        'reason' => 'Website order #' . $order->order_number . ' ' . $status . ($reason ? ': ' . $reason : ''),
                    ]);
                }

                $restored = true;
            }

            if ($sale && !$sale->is_cancelled) {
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

                $sale->update([
                    'is_cancelled' => true,
                    'payment_status' => 'Cancelled',
                    'cancelled_at' => now(),
                    'cancelled_by' => Auth::id(),
                    'cancellation_reason' => 'Website order ' . $status . ($reason ? ': ' . $reason : ''),
                ]);
            }

            $order->update([
                'status' => $status,
                'stock_reserved' => $order->stock_reserved && !$restored ? false : false,
                'cancelled_at' => now(),
                'cancellation_reason' => $reason,
                'payment_status' => $status === 'returned' ? 'refunded' : $order->payment_status,
            ]);
        });
    }

    public function markPaid(EcomOrder $order): EcomOrder
    {
        if ($order->payment_status === 'paid') {
            return $order;
        }

        DB::transaction(function () use ($order) {
            $order->refresh();
            $sale = $order->sale_id ? Sale::find($order->sale_id) : null;
            $account = Account::where('is_active', true)->first() ?? Account::first();

            if ($sale && !$sale->is_cancelled) {
                $due = (float) $sale->total - (float) $sale->paid_amount;
                if ($due > 0 && $sale->customer_id) {
                    Customer::whereKey($sale->customer_id)->decrement('balance', $due);
                }
                $sale->update([
                    'paid_amount' => $sale->total,
                    'payment_status' => 'Paid',
                    'account_id' => $account?->id ?: $sale->account_id,
                ]);
                if ($account) {
                    $account->credit((float) $sale->total);
                    FinanceTransaction::create([
                        'voucher_number' => FinanceTransaction::generateVoucherNumber('payment_in'),
                        'type' => 'payment_in',
                        'category' => 'website_sale',
                        'account_id' => $account->id,
                        'customer_id' => $sale->customer_id,
                        'amount' => (float) $sale->total,
                        'payment_method' => $account->name,
                        'payment_date' => now()->toDateString(),
                        'reference_number' => $order->order_number,
                        'notes' => 'Website order payment confirmed #' . $order->order_number,
                        'user_id' => Auth::id(),
                    ]);
                }
            }

            $order->update(['payment_status' => 'paid']);
        });

        return $order->fresh();
    }

    protected function assertAvailability(array $lines): void
    {
        foreach ($lines as $line) {
            $product = Product::whereKey($line['product_id'])->lockForUpdate()->first();
            if (!$product) {
                throw new \RuntimeException('A product in your bag is no longer available.');
            }

            if (!empty($line['variant_id'])) {
                $variant = ProductVariant::whereKey($line['variant_id'])->lockForUpdate()->first();
                if (!$variant || !$variant->is_active) {
                    throw new \RuntimeException("The selected volume for {$product->name} is no longer available.");
                }
                $available = (float) $variant->quantity;
            } else {
                $available = (float) $product->quantity;
            }

            if ($available + 0.00001 < (float) $line['base_quantity']) {
                throw new \RuntimeException("Insufficient stock for {$product->name}. Only {$available} available.");
            }
        }
    }

    protected function findOrCreateCustomer(array $data): ?Customer
    {
        $phone = trim((string) ($data['phone'] ?? ''));
        if ($phone === '') {
            return null;
        }

        $customer = Customer::where('phone', $phone)->first();
        if ($customer) {
            return $customer;
        }

        return Customer::create([
            'name' => $data['name'],
            'phone' => $phone,
            'address' => trim(($data['address'] ?? '') . ', ' . ($data['city'] ?? ''), ', '),
            'balance' => 0,
        ]);
    }

    public function notify(EcomOrder $order, string $event = 'placed'): void
    {
        $adminEmail = Setting::getValue('ecom_notify_email') ?: Setting::getValue('shop_email');
        $siteName = $this->store->siteName();
        $subject = match ($event) {
            'confirmed' => "Order {$order->order_number} confirmed — {$siteName}",
            'cancelled' => "Order {$order->order_number} cancelled — {$siteName}",
            'shipped' => "Order {$order->order_number} is on its way — {$siteName}",
            default => "Thank you for your order {$order->order_number} — {$siteName}",
        };

        $body = "Order: {$order->order_number}\nCustomer: {$order->customer_name}\n"
            . "Total: {$this->store->money($order->total)}\nStatus: {$order->status_label}\n"
            . "Payment: {$order->payment_method} ({$order->payment_status_label})\n"
            . "Delivery: {$order->address}, {$order->city}\n\nThank you for shopping with {$siteName}.";

        try {
            if ($order->email) {
                Mail::raw($body, fn ($message) => $message->to($order->email)->subject($subject));
            }
            if ($adminEmail) {
                Mail::raw($body, fn ($message) => $message->to($adminEmail)->subject('[New website order] ' . $order->order_number));
            }
        } catch (\Throwable $e) {
            Log::info('E-commerce order notification skipped: ' . $e->getMessage(), ['order' => $order->order_number]);
        }
    }
}
