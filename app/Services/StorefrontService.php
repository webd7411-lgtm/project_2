<?php

namespace App\Services;

use App\Models\Category;
use App\Models\EcomCategory;
use App\Models\EcomProduct;
use App\Models\Setting;

class StorefrontService
{
    protected static ?array $settings = null;

    public function settings(): array
    {
        if (static::$settings !== null) {
            return static::$settings;
        }

        $keys = [
            'shop_name', 'shop_tagline', 'shop_logo', 'shop_email', 'shop_phone', 'shop_phone_alt',
            'shop_address', 'currency', 'currency_symbol',
            'ecom_site_name', 'ecom_tagline', 'ecom_favicon', 'ecom_announcement',
            'ecom_hero_kicker', 'ecom_hero_title', 'ecom_hero_subtitle', 'ecom_hero_image',
            'ecom_primary_color', 'ecom_accent_color', 'ecom_dark_color', 'ecom_cream_color',
            'ecom_meta_title', 'ecom_meta_description', 'ecom_about_text', 'ecom_about_image',
            'ecom_contact_email', 'ecom_contact_phone', 'ecom_contact_address',
            'ecom_facebook', 'ecom_instagram', 'ecom_tiktok', 'ecom_whatsapp', 'ecom_youtube',
            'ecom_shipping_flat', 'ecom_free_shipping_threshold', 'ecom_city_shipping',
            'ecom_cod_enabled', 'ecom_bank_enabled', 'ecom_bank_details',
            'ecom_online_enabled', 'ecom_online_note',
            'ecom_stock_reservation', 'ecom_auto_publish', 'ecom_notify_email',
            'ecom_shipping_note', 'ecom_return_note',
        ];

        $values = [];
        foreach ($keys as $key) {
            $values[$key] = Setting::getValue($key);
        }

        return static::$settings = $values;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $value = $this->settings()[$key] ?? null;

        return ($value === null || $value === '') ? $default : $value;
    }

    public function siteName(): string
    {
        return (string) $this->get('ecom_site_name', $this->get('shop_name', config('app.name', 'Atelier')));
    }

    public function tagline(): string
    {
        return (string) $this->get('ecom_tagline', $this->get('shop_tagline', 'Quiet luxury, tailored for every day.'));
    }

    public function currencySymbol(): string
    {
        return (string) $this->get('currency_symbol', 'Rs.');
    }

    public function money($amount): string
    {
        return $this->currencySymbol() . ' ' . number_format((float) $amount, 0);
    }

    public function primaryColor(): string
    {
        return (string) $this->get('ecom_primary_color', '#1c1a17');
    }

    public function accentColor(): string
    {
        return (string) $this->get('ecom_accent_color', '#b08d57');
    }

    public function logoUrl(): ?string
    {
        $logo = $this->get('shop_logo');
        if ($logo && file_exists(public_path('storage/' . $logo))) {
            return asset('storage/' . $logo);
        }

        return null;
    }

    public function faviconUrl(): ?string
    {
        $fav = $this->get('ecom_favicon');
        if ($fav && file_exists(public_path('storage/' . $fav))) {
            return asset('storage/' . $fav);
        }

        return null;
    }

    public function navCategories()
    {
        $visible = EcomCategory::where('is_visible', true)->pluck('category_id')->all();

        return Category::query()
            ->whereIn('id', $visible)
            ->withCount(['products' => function ($q) {
                $q->whereHas('ecomProduct', fn ($e) => $e->where('is_published', true));
            }])
            ->orderBy('name')
            ->get();
    }

    public function publishedProducts()
    {
        return EcomProduct::query()
            ->published()
            ->with(['product.category', 'product.brand', 'product.variants']);
    }

    public function cities(): array
    {
        $raw = $this->get('ecom_city_shipping');
        $cities = ['Karachi', 'Lahore', 'Islamabad', 'Rawalpindi', 'Faisalabad', 'Multan', 'Peshawar', 'Quetta', 'Sialkot', 'Gujranwala', 'Hyderabad', 'Bahawalpur', 'Sargodha', 'Abbottabad'];

        if ($raw) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $cities = array_values(array_unique(array_merge($cities, array_keys($decoded))));
            }
        }

        sort($cities);

        return $cities;
    }

    public function cityShippingRates(): array
    {
        $raw = $this->get('ecom_city_shipping');
        if (!$raw) {
            return [];
        }
        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : [];
    }

    public function shippingFor(?string $city, float $subtotal): float
    {
        $freeThreshold = (float) $this->get('ecom_free_shipping_threshold', 0);
        if ($freeThreshold > 0 && $subtotal >= $freeThreshold) {
            return 0;
        }

        $rates = $this->cityShippingRates();
        if ($city && isset($rates[$city]) && is_numeric($rates[$city])) {
            return (float) $rates[$city];
        }

        return (float) $this->get('ecom_shipping_flat', 250);
    }

    public function paymentMethods(): array
    {
        $methods = [];
        if ((string) $this->get('ecom_cod_enabled', '1') === '1') {
            $methods['Cash on Delivery'] = 'Cash on Delivery';
        }
        if ((string) $this->get('ecom_bank_enabled', '1') === '1') {
            $methods['Bank Transfer'] = 'Bank Transfer / Manual Payment';
        }
        if ((string) $this->get('ecom_online_enabled', '0') === '1') {
            $methods['Online Payment'] = 'Online Payment Gateway';
        }

        return $methods ?: ['Cash on Delivery' => 'Cash on Delivery'];
    }
}
