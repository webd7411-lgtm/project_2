<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class EcomCategory extends Model
{
    protected $table = 'ecom_categories';

    protected $fillable = ['category_id', 'slug', 'image', 'description', 'is_visible', 'sort_order'];

    protected $casts = ['is_visible' => 'boolean'];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public static function syncFromCategory(Category $category): self
    {
        $row = static::firstOrNew(['category_id' => $category->id]);
        if (!$row->exists || empty($row->slug)) {
            $row->slug = static::uniqueSlug($category->name);
        }
        $row->save();

        return $row;
    }

    public static function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'category';
        $slug = $base;
        $i = 2;
        while (static::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }

    public function getImageUrlAttribute(): ?string
    {
        return $this->image ? asset('storage/' . $this->image) : null;
    }
}
