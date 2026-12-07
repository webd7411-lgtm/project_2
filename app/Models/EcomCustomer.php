<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class EcomCustomer extends Authenticatable
{
    use Notifiable;

    protected $table = 'ecom_customers';

    protected $fillable = ['name', 'email', 'phone', 'password'];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = ['password' => 'hashed'];

    public function addresses()
    {
        return $this->hasMany(EcomAddress::class, 'ecom_customer_id');
    }

    public function orders()
    {
        return $this->hasMany(EcomOrder::class, 'ecom_customer_id');
    }

    public function defaultAddress()
    {
        return $this->hasOne(EcomAddress::class, 'ecom_customer_id')->where('is_default', true);
    }
}
