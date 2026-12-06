<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Bilty extends Model
{
    use HasFactory;

    protected $fillable = [
        'bilty_number',
        'transport_company',
        'bilty_date',
        'dispatch_date',
        'origin_city',
        'destination_city',
        'driver_name',
        'vehicle_number',
        'expected_arrival_date',
        'transport_charges',
        'bilty_charges',
        'other_charges',
        'attachment_path',
        'remarks',
        'status',
        'created_by',
    ];

    protected $casts = [
        'bilty_date' => 'date',
        'dispatch_date' => 'date',
        'expected_arrival_date' => 'date',
        'transport_charges' => 'decimal:2',
        'bilty_charges' => 'decimal:2',
        'other_charges' => 'decimal:2',
    ];

    public function purchases()
    {
        return $this->belongsToMany(Purchase::class, 'bilty_purchase')->withTimestamps();
    }

    public function receipts()
    {
        return $this->hasMany(GoodsReceipt::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getTotalChargesAttribute()
    {
        return (float) $this->transport_charges + (float) $this->bilty_charges + (float) $this->other_charges;
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'arrived' => 'Arrived',
            'cancelled' => 'Cancelled',
            default => 'In Transit',
        };
    }

    public function getStatusColorAttribute(): string
    {
        return match ($this->status) {
            'arrived' => 'success',
            'cancelled' => 'danger',
            default => 'primary',
        };
    }
}
