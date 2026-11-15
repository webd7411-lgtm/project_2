<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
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
        $ws = $this->warehouseStock()->where('warehouse_id', $warehouseId)->first();
        return $ws ? (float)$ws->quantity : 0;
    }

    public function getShopStockAttribute()
    {
        $shop = Warehouse::getShopWarehouse();
        if (!$shop) {
            return (float)$this->quantity;
        }
        $ws = $this->warehouseStock()->where('warehouse_id', $shop->id)->first();
        return $ws ? (float)$ws->quantity : 0;
    }

    public function getGodownStockAttribute()
    {
        $shop = Warehouse::getShopWarehouse();
        $shopId = $shop ? $shop->id : 0;
        return (float) $this->warehouseStock()->where('warehouse_id', '!=', $shopId)->sum('quantity');
    }

    public function syncTotalQuantity()
    {
        $total = (float) $this->warehouseStock()->sum('quantity');
        $this->update(['quantity' => $total]);
        return $total;
    }
}
