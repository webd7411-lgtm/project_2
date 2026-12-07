<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EcomGallery extends Model
{
    protected $table = 'ecom_gallery';

    protected $fillable = ['title', 'image', 'link', 'sort_order', 'is_active'];

    protected $casts = ['is_active' => 'boolean'];

    public function getImageUrlAttribute(): ?string
    {
        return asset('storage/' . $this->image);
    }
}
