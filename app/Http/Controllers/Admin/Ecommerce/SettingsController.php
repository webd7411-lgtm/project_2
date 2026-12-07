<?php

namespace App\Http\Controllers\Admin\Ecommerce;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SettingsController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:settings.view')->only(['index']);
        $this->middleware('permission:settings.edit')->only(['update']);
    }

    public function index()
    {
        return view('admin.ecommerce.settings');
    }

    public function update(Request $request)
    {
        $request->validate([
            'ecom_site_name' => 'nullable|string|max:120',
            'ecom_tagline' => 'nullable|string|max:200',
            'ecom_announcement' => 'nullable|string|max:255',
            'ecom_hero_kicker' => 'nullable|string|max:120',
            'ecom_hero_title' => 'nullable|string|max:160',
            'ecom_hero_subtitle' => 'nullable|string|max:255',
            'ecom_primary_color' => 'nullable|string|max:20',
            'ecom_accent_color' => 'nullable|string|max:20',
            'ecom_dark_color' => 'nullable|string|max:20',
            'ecom_cream_color' => 'nullable|string|max:20',
            'ecom_meta_title' => 'nullable|string|max:200',
            'ecom_meta_description' => 'nullable|string|max:300',
            'ecom_about_text' => 'nullable|string',
            'ecom_contact_email' => 'nullable|email|max:180',
            'ecom_contact_phone' => 'nullable|string|max:40',
            'ecom_contact_address' => 'nullable|string|max:255',
            'ecom_facebook' => 'nullable|url|max:255',
            'ecom_instagram' => 'nullable|url|max:255',
            'ecom_tiktok' => 'nullable|url|max:255',
            'ecom_whatsapp' => 'nullable|string|max:255',
            'ecom_youtube' => 'nullable|url|max:255',
            'ecom_shipping_flat' => 'nullable|numeric|min:0',
            'ecom_free_shipping_threshold' => 'nullable|numeric|min:0',
            'ecom_city_shipping' => 'nullable|string',
            'ecom_bank_details' => 'nullable|string',
            'ecom_online_note' => 'nullable|string',
            'ecom_stock_reservation' => 'required|in:order,confirm',
            'ecom_notify_email' => 'nullable|email|max:180',
            'ecom_shipping_note' => 'nullable|string|max:255',
            'ecom_return_note' => 'nullable|string|max:255',
            'ecom_favicon' => 'nullable|image|mimes:png,jpg,jpeg,ico,webp|max:1024',
            'ecom_hero_image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:4096',
        ]);

        if ($request->filled('ecom_city_shipping')) {
            $decoded = json_decode($request->input('ecom_city_shipping'), true);
            if (!is_array($decoded)) {
                return back()->withInput()->withErrors(['ecom_city_shipping' => 'City shipping must be valid JSON, e.g. {"Lahore": 200, "Karachi": 300}.']);
            }
        }

        $fields = [
            'ecom_site_name', 'ecom_tagline', 'ecom_announcement', 'ecom_hero_kicker',
            'ecom_hero_title', 'ecom_hero_subtitle', 'ecom_primary_color', 'ecom_accent_color',
            'ecom_dark_color', 'ecom_cream_color', 'ecom_meta_title', 'ecom_meta_description',
            'ecom_about_text', 'ecom_contact_email', 'ecom_contact_phone', 'ecom_contact_address',
            'ecom_facebook', 'ecom_instagram', 'ecom_tiktok', 'ecom_whatsapp', 'ecom_youtube',
            'ecom_shipping_flat', 'ecom_free_shipping_threshold', 'ecom_city_shipping',
            'ecom_bank_details', 'ecom_online_note', 'ecom_stock_reservation', 'ecom_notify_email',
            'ecom_shipping_note', 'ecom_return_note',
        ];

        foreach ($fields as $field) {
            Setting::setValue($field, $request->input($field));
        }

        foreach (['ecom_cod_enabled', 'ecom_bank_enabled', 'ecom_online_enabled', 'ecom_auto_publish'] as $toggle) {
            Setting::setValue($toggle, $request->boolean($toggle) ? '1' : '0');
        }

        if ($request->hasFile('ecom_favicon')) {
            $old = Setting::getValue('ecom_favicon');
            if ($old && Storage::disk('public')->exists($old)) {
                Storage::disk('public')->delete($old);
            }
            Setting::setValue('ecom_favicon', $request->file('ecom_favicon')->store('ecommerce', 'public'));
        }

        if ($request->hasFile('ecom_hero_image')) {
            $old = Setting::getValue('ecom_hero_image');
            if ($old && Storage::disk('public')->exists($old)) {
                Storage::disk('public')->delete($old);
            }
            Setting::setValue('ecom_hero_image', $request->file('ecom_hero_image')->store('ecommerce', 'public'));
        }

        return redirect()->route('admin.ecommerce.settings')->with('success', 'Website settings saved.');
    }
}
