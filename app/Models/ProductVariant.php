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
