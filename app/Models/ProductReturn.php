<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProductReturn extends Model
{
    use HasFactory;

    protected $table = 'returns';

    protected $fillable = [
        'type',
        'reference_id',
        'return_number',
        'kind',
        'direction',
        'customer_id',
        'supplier_id',
        'warehouse_id',
        'product_id',
        'variant_id',
        'quantity',
        'unit',
        'base_quantity',
        'refund_amount',
        'account_id',
        'return_date',
        'reason',
        'exchange_number',
        'reference_number',
    ];

    protected $casts = [
        'quantity'      => 'decimal:2',
        'base_quantity' => 'decimal:2',
        'refund_amount' => 'decimal:2',
        'return_date'   => 'date',
    ];

    public function account()
    {
        return $this->belongsTo(Account::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function variant()
    {
        return $this->belongsTo(ProductVariant::class, 'variant_id');
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function getKindLabelAttribute(): string
    {
        return match ($this->kind) {
            'new'      => 'Without Bill',
            'exchange' => 'Exchange',
            default    => 'With Bill',
        };
    }
}
