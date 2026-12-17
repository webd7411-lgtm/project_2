<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'product_type',
        'barcode',
        'category_id',
        'brand_id',
        'size',
        'color',
        'fabric',
        'unit',
        'sub_unit',
        'conversion_factor',
        'purchase_price',
        'sub_unit_purchase_price',
        'selling_price',
        'sub_unit_price',
        'discount',
        'quantity',
        'min_stock_alert',
        'image_path',
        'description',
    ];

    protected $casts = [
        'purchase_price' => 'decimal:2',
        'sub_unit_purchase_price' => 'decimal:2',
        'selling_price' => 'decimal:2',
        'sub_unit_price' => 'decimal:2',
        'discount' => 'decimal:2',
        'quantity' => 'decimal:2',
        'min_stock_alert' => 'decimal:2',
        'conversion_factor' => 'decimal:2',
    ];

    public function hasSubUnit()
    {
        return !empty($this->sub_unit) && $this->conversion_factor > 1;
    }

    /**
     * Unit cost for this product from its most recent non-cancelled
     * purchase line (PurchaseItem.cost_price).
     *
     * Falls back to the product's purchase_price when the product
     * has no purchase yet.
     */
    public function lastPurchaseCostPerUnit(): float
    {
        $query = PurchaseItem::query()
            ->join('purchases', 'purchases.id', '=', 'purchase_items.purchase_id')
            ->where('purchase_items.product_id', $this->id)
            ->where('purchases.is_cancelled', false)
            ->orderByDesc('purchases.purchase_date')
            ->orderByDesc('purchases.id')
            ->orderByDesc('purchase_items.id')
            ->select('purchase_items.cost_price')
            ->first();

        if ($query) {
            return (float) $query->cost_price;
        }

        return (float) ($this->purchase_price ?: 0);
    }

    /**
     * Resolve the last purchase unit cost for a product/variant id
     * without loading the model first.
     */
    public static function lastPurchaseCostFor(int $productId, ?int $variantId = null): float
    {
        if ($variantId !== null) {
            $variant = ProductVariant::find($variantId);

            if ($variant) {
                return $variant->lastPurchaseCostPerUnit();
            }
        }

        $product = static::find($productId);

        return $product ? $product->lastPurchaseCostPerUnit() : 0.0;
    }

    public function isSet(): bool
    {
        return $this->product_type === 'set';
    }

    public function isVolume(): bool
    {
        return $this->product_type === 'volume';
    }

    public function isNormal(): bool
    {
        return !$this->isSet() && !$this->isVolume();
    }

    public function getTypeLabelAttribute(): string
    {
        return match ($this->product_type) {
            'set' => 'Set',
            'volume' => 'Volume',
            default => 'Normal',
        };
    }

    public function getSetSizeAttribute()
    {
        return $this->isSet() ? (float) ($this->conversion_factor ?: 1) : 0;
    }

    public function variants()
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function activeVariants()
    {
        return $this->hasMany(ProductVariant::class)->where('is_active', true)->orderBy('name');
    }

    /**
     * Human-readable stock: sets + loose pieces for set products,
     * volume-wise for volume products, plain quantity otherwise.
     */
    public function stockDisplay($warehouseId = null): string
    {
        $qty = (float) $this->quantity;
        $unit = $this->unit ?: 'pc';

        if ($this->isSet() && $this->conversion_factor > 1) {
            $factor = (float) $this->conversion_factor;
            $sets = (int) floor($qty / $factor);
            $loose = round($qty - ($sets * $factor), 2);
            $label = $this->sub_unit ?: 'Set';
            return "{$sets} {$label} + {$loose} {$unit} (total {$qty} {$unit})";
        }

        return "{$qty} {$unit}";
    }

    public function getStockSummaryAttribute()
    {
        $qty = (float) $this->quantity;
        $unit = $this->unit ?: 'pc';
        if ($this->hasSubUnit()) {
            $subQty = floor($qty / $this->conversion_factor);
            $remQty = fmod($qty, $this->conversion_factor);
            $summary = '';
            if ($subQty > 0) {
                $summary .= "{$subQty} {$this->sub_unit}";
            }
            if ($remQty > 0 || $subQty == 0) {
                $summary .= ($summary ? ' + ' : '') . "{$remQty} {$unit}";
            }
            return "{$summary} (Total: {$qty} {$unit})";
        }
        return "{$qty} {$unit}";
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function brand()
    {
        return $this->belongsTo(Brand::class);
    }

    public function stockAdjustments()
    {
        return $this->hasMany(StockAdjustment::class);
    }

    public function warehouseStock()
    {
        return $this->hasMany(WarehouseStock::class);
    }

    public function warehouses()
    {
        return $this->belongsToMany(Warehouse::class, 'warehouse_stock')
            ->withPivot('quantity')
            ->withTimestamps();
    }

    public function stockInWarehouse($warehouseId)
    {
        return (float) $this->warehouseStock()->where('warehouse_id', $warehouseId)->sum('quantity');
    }

    public function getShopStockAttribute()
    {
        $shop = Warehouse::getShopWarehouse();
        if (!$shop) {
            return (float)$this->quantity;
        }

        // Legacy data: warehouse_stock rows kabhi bane hi nahi, is liye product
        // ki total quantity hi shop stock maan lo (warna POS me 0 dikhta hai).
        if (!$this->warehouseStock()->exists()) {
            return (float) $this->quantity;
        }

        return (float) $this->warehouseStock()->where('warehouse_id', $shop->id)->sum('quantity');
    }

    public function getGodownStockAttribute()
    {
        $shop = Warehouse::getShopWarehouse();
        $shopId = $shop ? $shop->id : 0;
        return (float) $this->warehouseStock()->where('warehouse_id', '!=', $shopId)->sum('quantity');
    }

    public function syncTotalQuantity()
    {
        if ($this->isVolume()) {
            $total = (float) $this->variants()->sum('quantity');
        } else {
            $total = (float) $this->warehouseStock()->sum('quantity');
        }
        $this->update(['quantity' => $total]);
        return $total;
    }
}
