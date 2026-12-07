<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EcomSubscriber extends Model
{
    protected $table = 'ecom_subscribers';

    protected $fillable = ['email'];
}
