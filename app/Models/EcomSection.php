<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EcomSection extends Model
{
    protected $table = 'ecom_sections';

    protected $fillable = ['key', 'title', 'subtitle', 'sort_order', 'limit_count', 'style', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];
}
