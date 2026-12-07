<?php

namespace App\Services;

use App\Models\EcomCoupon;
use App\Models\EcomProduct;
use App\Models\ProductVariant;
use Illuminate\Support\Facades\Session;

class CartService
{
    protected const SESSION = 'ecom_cart';
    protected const COUPON = 'ecom_coupon';

    public function __construct(protected StorefrontService $store)
    {
    }

    protected function entries(): array
    {
        return Session::get(self::SESSION . '.items', []);
    }

    protected function saveEntries(array $entries): void
    {
        Session::put(self::SESSION . '.items', array_values($entries));
    }

    public function keyFor(int $productId, ?int $variantId, string $mode): string
    {
        return substr(md5($productId . '|' . ($variantId ?: 0) . '|' . $mode), 0, 16);
    }

    public function add(int $productId, ?int $variantId, string $mode, float $quantity): array
    {
        if ($quantity <= 0) {
            throw new \RuntimeException('Please choose a quantity.');
        }

        $mode = in_array($mode, ['set', 'piece', 'volume', 'normal'], true) ? $mode : 'normal';
        $line = $this->resolve([
            'product_id' => $productId,
            'variant_id' => $variantId,
            'mode' => $mode,
            'quantity' => $quantity,
        ]);

        if (!$line) {
            throw new \RuntimeException('This product is not available right now.');
        }

        if ($quantity > $line['available_units'] + 0.00001) {
            throw new \RuntimeException('Only ' . $this->formatQty($line['available_units']) . ' ' . $line['unit_label'] . ' available.');
        }

        $key = $line['key'];
        $entries = $this->entries();

        if (isset($entries[$key])) {
            $newQty = (float) $entries[$key]['quantity'] + $quantity;
            $check = $this->resolve([
                'product_id' => $productId,
                'variant_id' => $variantId,
                'mode' => $mode,
                'quantity' => $newQty,
            ]);
            if (!$check || $newQty > $check['available_units'] + 0.00001) {
                throw new \RuntimeException('Only ' . $this->formatQty($check['available_units'] ?? 0) . ' ' . ($check['unit_label'] ?? 'units') . ' available.');
            }
            $entries[$key]['quantity'] = round($newQty, 2);
        } else {
            $entries[$key] = [
                'product_id' => $productId,
                'variant_id' => $variantId,
                'mode' => $mode,
                'quantity' => round($quantity, 2),
            ];
        }

        $this->saveEntries($entries);

        return $this->summary();
    }

    public function update(string $key, float $quantity): array
    {
        $entries = $this->entries();
        if (!isset($entries[$key])) {
            return $this->summary();
        }

        if ($quantity <= 0) {
            unset($entries[$key]);
            $this->saveEntries($entries);
            return $this->summary();
        }

        $line = $this->resolve(array_merge($entries[$key], ['quantity' => $quantity]));
        if ($line && $quantity > $line['available_units'] + 0.00001) {
            $quantity = $line['available_units'];
        }

        $entries[$key]['quantity'] = round(max(0, $quantity), 2);
        $this->saveEntries($entries);

        return $this->summary();
    }

    public function remove(string $key): array
    {
        $entries = $this->entries();
        unset($entries[$key]);
        $this->saveEntries($entries);

        return $this->summary();
    }

    public function clear(): void
    {
        Session::forget([self::SESSION, self::COUPON]);
    }

    public function lines(): array
    {
        $lines = [];
        $changed = false;
        foreach ($this->entries() as $key => $entry) {
            $line = $this->resolve($entry);
            if (!$line) {
                $changed = true;
                continue;
            }
            $line['key'] = $key;
            $lines[] = $line;
        }

        if ($changed) {
            $kept = [];
            foreach ($lines as $line) {
                $kept[$line['key']] = [
                    'product_id' => $line['product_id'],
                    'variant_id' => $line['variant_id'],
                    'mode' => $line['mode'],
                    'quantity' => $line['quantity'],
                ];
            }
            $this->saveEntries($kept);
        }

        return $lines;
    }

    protected function resolve(array $entry): ?array
    {
        $productId = (int) ($entry['product_id'] ?? 0);
        $variantId = !empty($entry['variant_id']) ? (int) $entry['variant_id'] : null;
        $mode = $entry['mode'] ?? 'normal';
        $quantity = round(max(0.01, (float) ($entry['quantity'] ?? 1)), 2);

        $ecom = EcomProduct::published()
            ->with(['product.variants', 'product.category', 'product.brand'])
            ->where('product_id', $productId)
            ->first();

        if (!$ecom || !$ecom->product) {
            return null;
        }

        $product = $ecom->product;
        $key = $this->keyFor($product->id, $variantId, $mode);

        $line = [
            'key' => $key,
            'product_id' => $product->id,
            'variant_id' => $variantId,
            'mode' => $mode,
            'quantity' => $quantity,
            'product' => $product,
            'ecom' => $ecom,
            'name' => $product->name,
            'brand' => $product->brand->name ?? null,
            'category' => $product->category->name ?? null,
            'image' => $ecom->image_url,
            'variant_name' => null,
            'unit' => $product->unit ?: 'pc',
            'unit_label' => $product->unit ?: 'pc',
            'unit_price' => 0,
            'base_quantity' => $quantity,
            'set_size' => null,
            'available_units' => 0,
            'available_base' => 0,
        ];

        if ($product->isVolume()) {
            $variant = $variantId ? $product->variants->firstWhere('id', $variantId) : null;
            if (!$variant || !$variant->is_active) {
                return null;
            }
            $line['mode'] = 'volume';
            $line['variant_name'] = $variant->name;
            $line['unit_price'] = (float) ($variant->selling_price > 0 ? $variant->selling_price : $product->selling_price);
            $line['base_quantity'] = $quantity;
            $line['available_base'] = (float) $variant->quantity;
            $line['available_units'] = (float) $variant->quantity;
            $line['unit_label'] = $product->unit ?: 'pc';
            $line['sku'] = $variant->sku ?: $product->barcode;

            return $line;
        }

        if ($product->isSet()) {
            $factor = max(1, (float) ($product->conversion_factor ?: 1));
            $line['set_size'] = $factor;

            if ($mode === 'piece') {
                if (!$ecom->allow_piece_sale) {
                    return null;
                }
                $price = (float) $product->selling_price;
                if ((float) $product->discount > 0) {
                    $price = max(0, $price - (float) $product->discount);
                }
                $line['mode'] = 'piece';
                $line['unit_price'] = $price;
                $line['unit'] = $product->unit ?: 'pc';
                $line['unit_label'] = 'piece' . ((float) $product->quantity == 1 ? '' : 's');
                $line['base_quantity'] = $quantity;
                $line['available_base'] = (float) $product->quantity;
                $line['available_units'] = (float) $product->quantity;
            } else {
                $line['mode'] = 'set';
                $line['unit_price'] = $ecom->current_price;
                $line['unit'] = $product->sub_unit ?: 'Set';
                $line['unit_label'] = strtolower($product->sub_unit ?: 'set') . ($quantity == 1 ? '' : 's');
                $line['base_quantity'] = round($quantity * $factor, 2);
                $line['available_base'] = (float) $product->quantity;
                $line['available_units'] = round(((float) $product->quantity) / $factor, 2);
            }
            $line['sku'] = $product->barcode;

            return $line;
        }

        $line['mode'] = 'normal';
        $line['unit_price'] = $ecom->current_price;
        $line['unit'] = $product->unit ?: 'pc';
        $line['unit_label'] = $product->unit ?: 'pc';
        $line['base_quantity'] = $quantity;
        $line['available_base'] = (float) $product->quantity;
        $line['available_units'] = (float) $product->quantity;
        $line['sku'] = $product->barcode;

        return $line;
    }

    public function coupon(): ?EcomCoupon
    {
        $code = Session::get(self::COUPON);
        if (!$code) {
            return null;
        }

        $coupon = EcomCoupon::where('code', $code)->first();
        if (!$coupon || !$coupon->isValidFor($this->subtotal())) {
            return null;
        }

        return $coupon;
    }

    public function applyCoupon(string $code): array
    {
        $code = strtoupper(trim($code));
        $coupon = EcomCoupon::whereRaw('UPPER(code) = ?', [$code])->first();

        if (!$coupon) {
            throw new \RuntimeException('This coupon code is not valid.');
        }
        if (!$coupon->isValidFor($this->subtotal())) {
            throw new \RuntimeException('This coupon is not applicable to your order.');
        }

        Session::put(self::COUPON, $coupon->code);

        return $this->summary();
    }

    public function removeCoupon(): array
    {
        Session::forget(self::COUPON);

        return $this->summary();
    }

    public function subtotal(): float
    {
        $total = 0;
        foreach ($this->lines() as $line) {
            $total += $line['unit_price'] * $line['quantity'];
        }

        return round($total, 2);
    }

    public function couponDiscount(?float $subtotal = null): float
    {
        $coupon = $this->coupon();
        if (!$coupon) {
            return 0;
        }

        return $coupon->discountFor($subtotal ?? $this->subtotal());
    }

    public function summary(?string $city = null): array
    {
        $lines = $this->lines();
        $subtotal = 0;
        $count = 0;
        foreach ($lines as $line) {
            $subtotal += $line['unit_price'] * $line['quantity'];
            $count += $line['quantity'];
        }
        $subtotal = round($subtotal, 2);

        $coupon = $this->coupon();
        $discount = $coupon ? $coupon->discountFor($subtotal) : 0;
        $shipping = $lines ? $this->store->shippingFor($city, max(0, $subtotal - $discount)) : 0;
        $total = round(max(0, $subtotal - $discount) + $shipping, 2);

        return [
            'items' => $lines,
            'count' => round($count, 2),
            'count_label' => $this->formatQty($count),
            'subtotal' => $subtotal,
            'subtotal_label' => $this->store->money($subtotal),
            'discount' => round($discount, 2),
            'discount_label' => $this->store->money($discount),
            'shipping' => round($shipping, 2),
            'shipping_label' => $shipping > 0 ? $this->store->money($shipping) : 'Free',
            'total' => $total,
            'total_label' => $this->store->money($total),
            'coupon' => $coupon ? ['code' => $coupon->code, 'name' => $coupon->name] : null,
        ];
    }

    public function count(): float
    {
        $count = 0;
        foreach ($this->entries() as $entry) {
            $count += (float) ($entry['quantity'] ?? 0);
        }

        return round($count, 2);
    }

    public function isEmpty(): bool
    {
        return empty($this->entries());
    }

    public function formatQty($qty): string
    {
        $qty = (float) $qty;

        return rtrim(rtrim(number_format($qty, 2, '.', ''), '0'), '.') ?: '0';
    }
}
