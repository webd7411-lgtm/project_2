<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EcomOrderItem extends Model
{
    protected $table = 'ecom_order_items';

    protected $fillable = [
        'ecom_order_id', 'product_id', 'variant_id', 'product_name', 'variant_name',
        'sku', 'item_type', 'unit', 'unit_quantity', 'base_quantity', 'unit_price',
        'discount', 'total', 'set_size',
    ];

    protected $casts = [
        'unit_quantity' => 'decimal:2',
        'base_quantity' => 'decimal:2',
        'unit_price' => 'decimal:2',
        'discount' => 'decimal:2',
        'total' => 'decimal:2',
        'set_size' => 'decimal:2',
    ];

    public function order()
    {
        return $this->belongsTo(EcomOrder::class, 'ecom_order_id');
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
