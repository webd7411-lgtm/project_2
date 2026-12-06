<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GoodsReceipt extends Model
{
    use HasFactory;

    protected $fillable = [
        'grn_number',
        'purchase_id',
        'bilty_id',
        'receipt_date',
        'remarks',
        'total_received',
        'total_damaged',
        'total_short',
        'received_by',
    ];

    protected $casts = [
        'receipt_date' => 'date',
        'total_received' => 'decimal:2',
        'total_damaged' => 'decimal:2',
        'total_short' => 'decimal:2',
    ];

    public function purchase()
    {
        return $this->belongsTo(Purchase::class);
    }

    public function bilty()
    {
        return $this->belongsTo(Bilty::class);
    }

    public function items()
    {
        return $this->hasMany(GoodsReceiptItem::class);
    }

    public function receivedBy()
    {
        return $this->belongsTo(User::class, 'received_by');
    }
}
