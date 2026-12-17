<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PosVolumePricingTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        DB::beginTransaction();
    }

    protected function tearDown(): void
    {
        DB::rollBack();
        parent::tearDown();
    }

    public function test_pos_shows_volume_prices_instead_of_base_price(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);

        $product = Product::create([
            'name'          => 'Volume Price Test ' . uniqid(),
            'product_type'  => 'volume',
            'selling_price' => 350,
            'quantity'      => 240,
            'unit'          => 'pc',
        ]);

        ProductVariant::create([
            'product_id'    => $product->id,
            'name'          => 'Volume 2',
            'selling_price' => 12000,
            'quantity'      => 120,
        ]);
        ProductVariant::create([
            'product_id'    => $product->id,
            'name'          => 'Volume 3',
            'selling_price' => 14000,
            'quantity'      => 120,
        ]);

        $response = $this->actingAs($admin)->get(route('admin.sales.pos'));

        $response->assertOk();
        // Card par volume prices ka range dikhna chahiye, base 350 nahi.
        $response->assertSee('12,000.00');
        $response->assertSee('14,000.00');
        $response->assertDontSee('Rs. 350.00');

        // Modal me selected volume ki price overwrite nahi honi chahiye.
        $response->assertSee('activeModalProduct.currentPrice != null', false);
        $response->assertDontSee("document.getElementById('modalPriceInput').value = prod.base_price.toFixed(2);", false);
    }
}
