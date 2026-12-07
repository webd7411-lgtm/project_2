<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EcomAddress extends Model
{
    protected $table = 'ecom_addresses';

    protected $fillable = ['ecom_customer_id', 'label', 'name', 'phone', 'city', 'address', 'is_default'];

    protected $casts = ['is_default' => 'boolean'];

    public function customer()
    {
        return $this->belongsTo(EcomCustomer::class, 'ecom_customer_id');
    }
}
