<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function index(): JsonResponse
    {
        $settings = Setting::all()->pluck('value', 'key');
        return response()->json($settings);
    }

    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'shop_name'      => 'nullable|string|max:100',
            'shop_phone'     => 'nullable|string|max:30',
            'shop_address'   => 'nullable|string',
            'currency'       => 'nullable|string|max:10',
            'tax_rate'       => 'nullable|numeric|min:0|max:100',
            'invoice_footer' => 'nullable|string',
        ]);

        foreach ($data as $key => $value) {
            Setting::setValue($key, $value);
        }

        if ($request->hasFile('logo')) {
            $path = $request->file('logo')->store('settings', 'public');
            Setting::setValue('logo_path', $path);
        }

        AuditLog::record('Settings Updated', 'Shop settings were updated.');
        return response()->json(['message' => 'Settings saved', 'settings' => Setting::all()->pluck('value', 'key')]);
    }
}
