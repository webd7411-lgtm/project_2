<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Sale extends Model
{
    use HasFactory;

    protected $fillable = [
        'invoice_number',
        'channel',
        'ecom_order_id',
        'website_reference',
        'customer_id',
        'warehouse_id',
        'sale_date',
        'subtotal',
        'discount',
        'tax',
        'total',
        'paid_amount',
        'payment_method',
        'account_id',
        'payment_status',
        'is_held',
        'hold_reference',
        'is_cancelled',
        'cancelled_at',
        'cancelled_by',
        'cancellation_reason',
    ];

    protected $casts = [
        'is_held' => 'boolean',
        'is_cancelled' => 'boolean',
        'cancelled_at' => 'datetime',
    ];

    public function cancelledBy()
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function account()
    {
        return $this->belongsTo(Account::class);
    }

    public function ecomOrder()
    {
        return $this->belongsTo(EcomOrder::class, 'ecom_order_id');
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function items()
    {
        return $this->hasMany(SaleItem::class);
    }
}
