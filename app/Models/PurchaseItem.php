<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PurchaseItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'purchase_id',
        'product_id',
        'variant_id',
        'quantity',
        'unit',
        'unit_quantity',
        'base_quantity',
        'received_quantity',
        'damaged_quantity',
        'short_quantity',
        'cost_price',
    ];

    protected $casts = [
        'quantity' => 'decimal:2',
        'unit_quantity' => 'decimal:2',
        'base_quantity' => 'decimal:2',
        'received_quantity' => 'decimal:2',
        'damaged_quantity' => 'decimal:2',
        'short_quantity' => 'decimal:2',
    ];

    public function getPendingQuantityAttribute(): float
    {
        return max(0, (float) $this->quantity - (float) $this->received_quantity - (float) $this->damaged_quantity - (float) $this->short_quantity);
    }

    public function purchase()
    {
        return $this->belongsTo(Purchase::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function variant()
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }
}
