<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'paymentable_type',
        'paymentable_id',
        'amount',
        'account_id',
        'payment_method',
        'payment_date',
        'notes',
    ];

    public function account()
    {
        return $this->belongsTo(Account::class);
    }

    public function paymentable()
    {
        return $this->morphTo();
    }
}
