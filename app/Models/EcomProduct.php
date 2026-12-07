<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class EcomProduct extends Model
{
    protected $table = 'ecom_products';

    protected $fillable = [
        'product_id', 'slug', 'website_price', 'sale_price', 'website_description',
        'seo_title', 'seo_description', 'images', 'is_published', 'is_featured',
        'is_new_arrival', 'is_best_seller', 'is_trending', 'allow_piece_sale', 'sort_order',
    ];

    protected $casts = [
        'images' => 'array',
        'website_price' => 'decimal:2',
        'sale_price' => 'decimal:2',
        'is_published' => 'boolean',
        'is_featured' => 'boolean',
        'is_new_arrival' => 'boolean',
        'is_best_seller' => 'boolean',
        'is_trending' => 'boolean',
        'allow_piece_sale' => 'boolean',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function scopePublished($query)
    {
        return $query->where('is_published', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderByDesc('id');
    }

    /**
     * Keep the website row in sync whenever a product is created/updated
     * in the management software. Never duplicates products.
     */
    public static function syncFromProduct(Product $product): self
    {
        $row = static::firstOrNew(['product_id' => $product->id]);

        if (!$row->exists) {
            $row->slug = static::uniqueSlug($product->name, $product->id);
            $row->is_published = (string) Setting::getValue('ecom_auto_publish', '1') === '1';
            $row->allow_piece_sale = true;
        } elseif (empty($row->slug)) {
            $row->slug = static::uniqueSlug($product->name, $product->id);
        }

        $row->save();

        return $row;
    }

    public static function uniqueSlug(string $name, ?int $ignoreProductId = null): string
    {
        $base = Str::slug($name) ?: 'product';
        $slug = $base;
        $i = 2;

        while (static::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }

    public function getImageUrlAttribute(): ?string
    {
        $images = $this->images ?: [];
        $path = $images[0] ?? $this->product?->image_path;

        return $path ? asset('storage/' . $path) : null;
    }

    public function getGalleryAttribute(): array
    {
        $paths = $this->images ?: [];
        if ($this->product?->image_path) {
            array_unshift($paths, $this->product->image_path);
        }

        $paths = array_values(array_unique(array_filter($paths)));

        return array_map(fn ($p) => asset('storage/' . $p), $paths);
    }

    public function getTitleAttribute(): string
    {
        return $this->seo_title ?: $this->product?->name ?? 'Product';
    }

    public function getDescriptionAttribute(): string
    {
        return $this->website_description ?: ($this->product?->description ?? '');
    }

    /**
     * Base (non-discounted) price for the product.
     */
    public function getBasePriceAttribute(): float
    {
        $product = $this->product;
        if (!$product) {
            return 0;
        }

        if ($product->isSet()) {
            return (float) ($this->website_price ?? $product->sub_unit_price ?? ($product->selling_price * max(1, (float) $product->conversion_factor)));
        }

        if ($product->isVolume()) {
            $min = $product->variants->min('selling_price');
            return (float) ($min ?? $product->selling_price);
        }

        return (float) ($this->website_price ?? $product->selling_price);
    }

    public function getSalePriceAttribute($value): ?float
    {
        if ($value !== null) {
            return (float) $value;
        }

        $product = $this->product;
        if (!$product) {
            return null;
        }

        if ($product->isVolume()) {
            return null;
        }

        $flat = (float) $product->discount;
        if ($flat > 0) {
            return max(0, $this->base_price - $flat);
        }

        return null;
    }

    public function getCurrentPriceAttribute(): float
    {
        return $this->sale_price ?? $this->base_price;
    }

    public function getDiscountPercentAttribute(): ?int
    {
        $base = $this->base_price;
        $sale = $this->sale_price;
        if (!$sale || $base <= 0 || $sale >= $base) {
            return null;
        }

        return (int) round((($base - $sale) / $base) * 100);
    }

    public function getInStockAttribute(): bool
    {
        $product = $this->product;
        if (!$product) {
            return false;
        }

        if ($product->isVolume()) {
            return $product->variants->contains(fn ($v) => (float) $v->quantity > 0);
        }

        return (float) $product->quantity > 0;
    }
}
