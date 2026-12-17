<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Models\StockAdjustment;
use App\Models\Warehouse;
use App\Models\WarehouseStock;
use Illuminate\Support\Facades\DB;

/**
 * Single place for every stock movement so purchase, sale, returns,
 * adjustments and cancellations always agree on stock and the ledger.
 *
 * Stock is always stored in the product's base unit (pieces for set
 * products). Volume products additionally track stock per variant.
 */
class InventoryService
{
    public function allowNegativeStock(): bool
    {
        return (string) Setting::getValue('allow_negative_stock', '0') === '1';
    }

    /**
     * Move stock and write a ledger row with previous/new stock.
     *
     * @param  array{type?:string,reason?:string,warehouse_id?:int|null,variant_id?:int|null,reference_number?:string|null,unit?:string|null,allow_negative?:bool}  $options
     */
    public function change(Product $product, float $delta, array $options = []): StockAdjustment
    {
        $warehouseId = $options['warehouse_id'] ?? null;
        $variantId = !empty($options['variant_id']) ? (int) $options['variant_id'] : null;
        $unit = $options['unit'] ?? ($product->unit ?: 'pc');

        $variant = $variantId
            ? ProductVariant::where('product_id', $product->id)->findOrFail($variantId)
            : null;

        $previousGlobal = $variant ? (float) $variant->quantity : (float) $product->quantity;

        $previous = $variant
            ? $previousGlobal
            : ($warehouseId ? $this->productStockInWarehouse($product, (int) $warehouseId) : $previousGlobal);

        $allowNegative = $options['allow_negative'] ?? $this->allowNegativeStock();
        $new = $previous + $delta;

        // Warehouse-wise check (neeche) already covers non-variant stock jab
        // warehouse diya gaya ho; legacy products ka warehouse row na hone par
        // global check galat "insufficient" de deta tha.
        if (!$allowNegative && $new < -0.00001 && (!$warehouseId || $variant)) {
            $label = $product->name . ($variant ? ' (' . $variant->name . ')' : '');
            throw new \RuntimeException("Insufficient stock for {$label}. Available: " . max(0, $previous) . " {$unit}, required: " . abs($delta) . " {$unit}.");
        }

        // Resolve and validate warehouse stock BEFORE mutating product/variant quantities
        // so a failed warehouse check never leaves partial mutations behind.
        $warehouseRow = null;
        $warehouseNew = null;
        if ($warehouseId) {
            $warehouseRow = WarehouseStock::where('warehouse_id', $warehouseId)
                ->where('product_id', $product->id)
                ->where('variant_id', $variantId ?: 0)
                ->first();

            if (!$warehouseRow) {
                // Only treat global stock as belonging to this warehouse if NO warehouse_stock
                // rows exist anywhere for this product/variant (true legacy product).
                // Otherwise, a new warehouse starts at 0 so stock is never duplicated!
                $hasAnyWarehouseRows = WarehouseStock::where('product_id', $product->id)
                    ->where('variant_id', $variantId ?: 0)
                    ->exists();
                $initialWarehouseQty = $hasAnyWarehouseRows ? 0.0 : $previousGlobal;

                $warehouseRow = new WarehouseStock([
                    'warehouse_id' => $warehouseId,
                    'product_id' => $product->id,
                    'variant_id' => $variantId ?: 0,
                    'quantity' => $initialWarehouseQty,
                ]);
            }

            $warehouseCurrent = (float) $warehouseRow->quantity;
            $warehouseNew = $warehouseCurrent + $delta;

            // Warehouse-wise check: Shop me stock na ho to Godam ka stock bech kar
            // Shop ka stock negative nahi kiya ja sakta.
            if (!$allowNegative && $delta < 0 && $warehouseNew < -0.00001) {
                $label = $product->name . ($variant ? ' (' . $variant->name . ')' : '');
                $warehouseName = Warehouse::find($warehouseId)?->name ?? 'selected warehouse';
                throw new \RuntimeException(
                    "Insufficient stock for {$label} in {$warehouseName}. Available: " . max(0, $warehouseCurrent) . " {$unit}, required: " . abs($delta) . " {$unit}. Pehle stock transfer karein."
                );
            }
        }

        if ($variant) {
            $variant->quantity = $new;
            $variant->save();
        }

        // Product-level total quantity (sum of all variants for volume products).
        if ($variant) {
            $product->forceFill(['quantity' => (float) $product->variants()->sum('quantity')])->save();
        } else {
            $product->forceFill(['quantity' => (float) $product->quantity + $delta])->save();
        }

        if ($warehouseRow !== null) {
            $warehouseRow->quantity = $warehouseNew;
            $warehouseRow->save();
        }

        return StockAdjustment::create([
            'product_id' => $product->id,
            'variant_id' => $variantId,
            'warehouse_id' => $warehouseId,
            'type' => $options['type'] ?? 'Adjustment',
            'reference_number' => $options['reference_number'] ?? null,
            'quantity_change' => $delta,
            'unit' => $unit,
            'previous_stock' => $previous,
            'new_stock' => $new,
            'reason' => $options['reason'] ?? null,
        ]);
    }

    /**
     * Set absolute stock (used by the stock adjustment screen).
     */
    public function setTo(Product $product, float $target, array $options = []): StockAdjustment
    {
        $warehouseId = $options['warehouse_id'] ?? null;
        $variantId = !empty($options['variant_id']) ? (int) $options['variant_id'] : null;

        if ($variantId) {
            $variants = $product->variants();
            $current = (float) $variants->whereKey($variantId)->value('quantity');
        } elseif ($warehouseId) {
            $current = $this->productStockInWarehouse($product, (int) $warehouseId);
        } else {
            $current = (float) $product->quantity;
        }

        return $this->change($product, $target - $current, $options);
    }

    public function productStockInWarehouse(Product $product, int $warehouseId): float
    {
        return (float) WarehouseStock::where('warehouse_id', $warehouseId)
            ->where('product_id', $product->id)
            ->where('variant_id', 0)
            ->sum('quantity');
    }

    /**
     * Recalculate a product's total quantity from its variants.
     */
    public function syncVariantProduct(Product $product): float
    {
        $total = (float) $product->variants()->sum('quantity');
        $product->forceFill(['quantity' => $total])->save();
        return $total;
    }

    public function shopWarehouseId(): ?int
    {
        return Warehouse::getShopWarehouse()?->id;
    }
}
