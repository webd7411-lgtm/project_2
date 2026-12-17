<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductVariant extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id',
        'name',
        'sku',
        'barcode',
        'purchase_price',
        'selling_price',
        'quantity',
        'min_stock_alert',
        'is_active',
    ];

    protected $casts = [
        'purchase_price' => 'decimal:2',
        'selling_price' => 'decimal:2',
        'quantity' => 'decimal:2',
        'min_stock_alert' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Unit cost for this variant from its most recent non-cancelled
     * purchase line. Falls back to the variant's purchase_price.
     */
    public function lastPurchaseCostPerUnit(): float
    {
        $query = PurchaseItem::query()
            ->join('purchases', 'purchases.id', '=', 'purchase_items.purchase_id')
            ->where('purchase_items.variant_id', $this->id)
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

    public function stockAdjustments()
    {
        return $this->hasMany(StockAdjustment::class, 'variant_id');
    }

    public function warehouseStock()
    {
        return $this->hasMany(WarehouseStock::class, 'variant_id');
    }

    public function stockInWarehouse($warehouseId)
    {
        return (float) $this->warehouseStock()->where('warehouse_id', $warehouseId)->sum('quantity');
    }

    public function getStockSummaryAttribute()
    {
        $unit = $this->product->unit ?? 'pc';
        return ((float) $this->quantity) . ' ' . $unit;
    }
}
