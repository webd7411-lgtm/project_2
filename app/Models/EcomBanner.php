<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EcomBanner extends Model
{
    protected $table = 'ecom_banners';

    protected $fillable = [
        'type', 'position', 'kicker', 'title', 'subtitle', 'button_text', 'button_link',
        'image', 'mobile_image', 'theme', 'sort_order', 'is_active',
    ];

    protected $casts = ['is_active' => 'boolean'];

    public function getImageUrlAttribute(): ?string
    {
        return $this->image ? asset('storage/' . $this->image) : null;
    }

    public function getMobileImageUrlAttribute(): ?string
    {
        return $this->mobile_image ? asset('storage/' . $this->mobile_image) : $this->image_url;
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }
}
