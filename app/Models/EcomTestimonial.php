<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EcomTestimonial extends Model
{
    protected $table = 'ecom_testimonials';

    protected $fillable = ['name', 'designation', 'quote', 'image', 'rating', 'is_active', 'sort_order'];

    protected $casts = ['is_active' => 'boolean', 'rating' => 'integer'];

    public function getImageUrlAttribute(): ?string
    {
        return $this->image ? asset('storage/' . $this->image) : null;
    }
}
