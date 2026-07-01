<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StockAdjustment extends Model
{
    use HasFactory;

    protected $fillable = ['product_id', 'type', 'quantity_change', 'reason'];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
