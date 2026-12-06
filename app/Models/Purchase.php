<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Purchase extends Model
{
    use HasFactory;

    protected $fillable = [
        'purchase_number',
        'supplier_invoice_no',
        'supplier_id',
        'warehouse_id',
        'purchase_date',
        'status',
        'dispatched_at',
        'total_cost',
        'discount',
        'paid_amount',
        'account_id',
        'payment_status',
        'is_cancelled',
        'cancelled_at',
        'cancelled_by',
        'cancellation_reason',
    ];

    protected $casts = [
        'is_cancelled' => 'boolean',
        'cancelled_at' => 'datetime',
        'dispatched_at' => 'datetime',
        'discount' => 'decimal:2',
    ];

    public function cancelledBy()
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function account()
    {
        return $this->belongsTo(Account::class);
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class);
    }

    public function warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function items()
    {
        return $this->hasMany(PurchaseItem::class);
    }

    public function bilties()
    {
        return $this->belongsToMany(Bilty::class, 'bilty_purchase')->withTimestamps();
    }

    public function receipts()
    {
        return $this->hasMany(GoodsReceipt::class);
    }

    public function getStatusLabelAttribute(): string
    {
        if ($this->is_cancelled) {
            return 'Cancelled';
        }

        return \App\Services\PurchaseTransitService::label($this->status);
    }

    public function getStatusColorAttribute(): string
    {
        if ($this->is_cancelled) {
            return 'danger';
        }

        return \App\Services\PurchaseTransitService::color($this->status);
    }

    public function getOrderedQuantityAttribute(): float
    {
        return (float) $this->items->sum('quantity');
    }

    public function getReceivedQuantityAttribute(): float
    {
        return (float) $this->items->sum('received_quantity');
    }

    public function getPendingQuantityAttribute(): float
    {
        return (float) $this->items->sum('pending_quantity');
    }
}
