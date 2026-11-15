<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SettingController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:settings.view')->only(['index']);
        $this->middleware('permission:settings.edit')->only(['update']);
    }
    public function index()
    {
        return view('settings.index');
    }

    public function update(Request $request)
    {
        $request->validate([
            'shop_name'       => 'required|string|max:255',
            'shop_tagline'    => 'nullable|string|max:255',
            'shop_email'      => 'nullable|email|max:255',
            'shop_phone'      => 'nullable|string|max:30',
            'shop_phone_alt'  => 'nullable|string|max:30',
            'shop_address'    => 'nullable|string',
            'shop_ntn'        => 'nullable|string|max:50',
            'currency'        => 'required|string|max:10',
            'currency_symbol' => 'nullable|string|max:10',
            'tax_rate'        => 'nullable|numeric|min:0|max:100',
            'receipt_header'  => 'nullable|string|max:255',
            'receipt_footer'  => 'nullable|string',
            'invoice_policy'  => 'nullable|string',
            'shop_logo'       => 'nullable|image|mimes:jpeg,png,jpg,gif,svg,webp|max:3072',
        ]);

        // Handle Logo Upload
        if ($request->hasFile('shop_logo')) {
            $oldLogo = Setting::getValue('shop_logo');
            if ($oldLogo && Storage::disk('public')->exists($oldLogo)) {
                Storage::disk('public')->delete($oldLogo);
            }

            $path = $request->file('shop_logo')->store('logos', 'public');
            Setting::setValue('shop_logo', $path);
        } elseif ($request->boolean('remove_logo')) {
            $oldLogo = Setting::getValue('shop_logo');
            if ($oldLogo && Storage::disk('public')->exists($oldLogo)) {
                Storage::disk('public')->delete($oldLogo);
            }
            Setting::setValue('shop_logo', null);
        }

        // Save all other fields
        $fields = [
            'shop_name',
            'shop_tagline',
            'shop_email',
            'shop_phone',
            'shop_phone_alt',
            'shop_address',
            'shop_ntn',
            'currency',
            'currency_symbol',
            'tax_rate',
            'receipt_header',
            'receipt_footer',
            'invoice_policy',
        ];

        foreach ($fields as $field) {
            Setting::setValue($field, $request->input($field));
        }

        return redirect()->route('admin.settings.index')->with('success', 'Shop settings have been updated and applied across the entire system successfully.');
    }
}
