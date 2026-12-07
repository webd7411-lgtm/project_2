<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EcomReview extends Model
{
    protected $table = 'ecom_reviews';

    protected $fillable = [
        'product_id', 'ecom_customer_id', 'name', 'email', 'rating', 'title', 'comment', 'is_approved',
    ];

    protected $casts = ['is_approved' => 'boolean', 'rating' => 'integer'];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function customer()
    {
        return $this->belongsTo(EcomCustomer::class, 'ecom_customer_id');
    }
}
