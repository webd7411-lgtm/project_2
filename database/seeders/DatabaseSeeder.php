<?php

namespace Database\Seeders;

use App\Models\Warehouse;
use App\Models\Category;
use App\Models\Brand;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // --- Admin User ---
        User::updateOrCreate(
            ['email' => 'admin@alicutpeace.com'],
            [
                'name'     => 'Admin',
                'password' => Hash::make('admin123'),
                'role'     => 'admin',
            ]
        );

        // --- Staff User ---
        User::updateOrCreate(
            ['email' => 'staff@alicutpeace.com'],
            [
                'name'     => 'Staff',
                'password' => Hash::make('staff123'),
                'role'     => 'staff',
            ]
        );

        // --- Default Categories ---
        $categories = ['Shirts', 'Trousers', 'Kameez', 'Shalwar', 'Fabric', 'Suits', 'Jackets', 'Accessories'];
        foreach ($categories as $cat) {
            Category::firstOrCreate(['name' => $cat]);
        }

        // --- Default Brands ---
        $brands = ['Gul Ahmed', 'Alkaram', 'Bonanza', 'Charcoal', 'Labels', 'J.', 'Khaadi', 'Bareeze'];
        foreach ($brands as $brand) {
            Brand::firstOrCreate(['name' => $brand]);
        }

        // --- Default Settings ---
        $defaults = [
            'shop_name'       => 'Ali Cut Peace',
            'shop_phone'      => '+92-XXX-XXXXXXX',
            'shop_address'    => 'Main Bazar, Lahore, Pakistan',
            'currency'        => 'PKR',
            'tax_rate'        => '0',
            'receipt_footer'  => 'Thank you for shopping at Ali Cut Peace!',
            'logo_path'       => '',
        ];
        foreach ($defaults as $key => $value) {
            Setting::firstOrCreate(['key' => $key], ['value' => $value]);
        }

        // --- Default Warehouse ---
        Warehouse::firstOrCreate(
            ['name' => 'Main Warehouse'],
            [
                'address' => 'Main Bazar, Lahore',
                'phone'   => '+92-XXX-XXXXXXX',
                'status'  => 'active',
            ]
        );
    }
}
