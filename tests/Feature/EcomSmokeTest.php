<?php

namespace Tests\Feature;

use App\Models\EcomProduct;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class EcomSmokeTest extends TestCase
{
    use DatabaseTransactions;

    protected function admin()
    {
        $user = User::where('role', 'admin')->firstOrFail();
        $user->forceFill(['email_verified_at' => now()])->save();

        return $user;
    }

    public function test_admin_ecommerce_pages_render(): void
    {
        $this->actingAs($this->admin());

        $routes = [
            '/admin/ecommerce',
            '/admin/ecommerce/orders',
            '/admin/ecommerce/products',
            '/admin/ecommerce/categories',
            '/admin/ecommerce/content',
            '/admin/ecommerce/coupons',
            '/admin/ecommerce/customers',
            '/admin/ecommerce/reviews',
            '/admin/ecommerce/settings',
        ];

        foreach ($routes as $route) {
            $response = $this->get($route);
            $this->assertSame(200, $response->getStatusCode(), $route . ' returned ' . $response->getStatusCode());
        }
    }

    public function test_storefront_product_page_renders(): void
    {
        $ecom = EcomProduct::where('is_published', true)->firstOrFail();
        $response = $this->get('/product/' . $ecom->slug);
        $response->assertStatus(200);
    }

    public function test_customer_account_pages_render(): void
    {
        $customer = \App\Models\EcomCustomer::create([
            'name' => 'Smoke Customer',
            'email' => 'smoke-customer@example.test',
            'phone' => '03007654321',
            'password' => 'password123',
        ]);

        $this->actingAs($customer, 'ecom');

        foreach (['/account/profile', '/account/orders', '/account/addresses'] as $route) {
            $this->get($route)->assertStatus(200);
        }
    }

    public function test_coupon_applies_to_cart(): void
    {
        $product = \App\Models\Product::where('quantity', '>', 5)->firstOrFail();
        \App\Models\EcomCoupon::create([
            'code' => 'SMOKE10',
            'name' => 'Smoke test coupon',
            'type' => 'percent',
            'value' => 10,
            'min_order' => 0,
            'is_active' => true,
        ]);

        $this->get('/cart')->assertStatus(200);
        $this->postJson('/cart/add', [
            'product_id' => $product->id,
            'mode' => 'normal',
            'quantity' => 1,
        ])->assertStatus(200);

        $response = $this->postJson('/cart/coupon', ['code' => 'SMOKE10'])->assertStatus(200);
        $this->assertGreaterThan(0, (float) $response->json('summary.discount'));
        $this->assertSame('SMOKE10', $response->json('summary.coupon.code'));
    }

    public function test_checkout_creates_sale_and_cancel_releases_stock(): void
    {
        $product = \App\Models\Product::where('product_type', 'normal')
            ->where('quantity', '>', 5)
            ->where('id', '!=', 3)
            ->firstOrFail();
        $before = (float) $product->quantity;

        $this->get('/cart')->assertStatus(200);

        $this->postJson('/cart/add', [
            'product_id' => $product->id,
            'mode' => 'normal',
            'quantity' => 2,
        ])->assertStatus(200);

        $this->get('/checkout')->assertStatus(200);

        $response = $this->post('/checkout', [
            'name' => 'Smoke Test Buyer',
            'phone' => '03001234567',
            'email' => 'smoke@example.test',
            'city' => 'Karachi',
            'address' => 'House 1, Test Street',
            'notes' => 'Automated smoke test',
            'payment_method' => 'Cash on Delivery',
        ]);

        $response->assertRedirect();
        $location = $response->headers->get('Location');
        preg_match('#/order/([^/]+)/confirmation#', (string) $location, $matches);
        $this->assertNotEmpty($matches[1] ?? null, 'Confirmation redirect missing order number.');
        $order = \App\Models\EcomOrder::where('order_number', $matches[1])->firstOrFail();

        $this->assertSame('website', $order->sale->channel);
        $this->assertNotNull($order->sale_id);
        $this->assertEqualsWithDelta($before - 2, (float) $product->fresh()->quantity, 0.001);

        $this->get('/order/' . $order->order_number . '/confirmation')->assertStatus(200);

        $this->actingAs($this->admin());
        $this->get('/admin/ecommerce/orders/' . $order->id)->assertStatus(200);
        $this->get('/admin/ecommerce/orders/' . $order->id . '/invoice')->assertStatus(200);

        $this->post('/admin/ecommerce/orders/' . $order->id . '/cancel', [
            'reason' => 'Smoke test cancellation',
        ])->assertRedirect();

        $order->refresh();
        $this->assertSame('cancelled', $order->status);
        $this->assertTrue((bool) $order->sale->fresh()->is_cancelled);
        $this->assertEqualsWithDelta($before, (float) $product->fresh()->quantity, 0.001);
    }
}
