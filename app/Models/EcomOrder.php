<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EcomOrder extends Model
{
    protected $table = 'ecom_orders';

    public const STATUSES = [
        'pending' => 'Pending',
        'confirmed' => 'Confirmed',
        'processing' => 'Processing',
        'ready_for_dispatch' => 'Ready for Dispatch',
        'shipped' => 'Shipped',
        'delivered' => 'Delivered',
        'cancelled' => 'Cancelled',
        'returned' => 'Returned',
    ];

    public const PAYMENT_STATUSES = [
        'unpaid' => 'Unpaid',
        'pending' => 'Pending Verification',
        'paid' => 'Paid',
        'refunded' => 'Refunded',
    ];

    protected $fillable = [
        'order_number', 'sale_id', 'ecom_customer_id', 'customer_id', 'customer_name',
        'phone', 'email', 'city', 'address', 'notes', 'subtotal', 'discount', 'shipping',
        'total', 'coupon_code', 'payment_method', 'payment_status', 'status',
        'stock_reserved', 'reserved_at', 'confirmed_at', 'cancelled_at', 'cancellation_reason',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'discount' => 'decimal:2',
        'shipping' => 'decimal:2',
        'total' => 'decimal:2',
        'stock_reserved' => 'boolean',
        'reserved_at' => 'datetime',
        'confirmed_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function items()
    {
        return $this->hasMany(EcomOrderItem::class, 'ecom_order_id');
    }

    public function sale()
    {
        return $this->belongsTo(Sale::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function account()
    {
        return $this->belongsTo(EcomCustomer::class, 'ecom_customer_id');
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst(str_replace('_', ' ', $this->status));
    }

    public function getPaymentStatusLabelAttribute(): string
    {
        return self::PAYMENT_STATUSES[$this->payment_status] ?? ucfirst($this->payment_status);
    }

    public function getIsOpenAttribute(): bool
    {
        return !in_array($this->status, ['cancelled', 'returned', 'delivered'], true);
    }

    public static function generateNumber(): string
    {
        $prefix = 'WEB-' . now()->format('Ymd') . '-';

        do {
            $candidate = $prefix . strtoupper(\Illuminate\Support\Str::random(6));
        } while (static::where('order_number', $candidate)->exists());

        return $candidate;
    }
}
