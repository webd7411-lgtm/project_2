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
        'product_id',
        'quantity',
        'refund_amount',
        'return_date',
        'reason',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
