<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class NumberFormatSmokeTest extends TestCase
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

    public function test_main_pages_render_and_load_number_formatter(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);
        $this->actingAs($admin);

        $pages = [
            route('admin.dashboard'),
            route('admin.products.index'),
            route('admin.sales.index'),
            route('admin.sales.pos'),
            route('admin.purchases.index'),
            route('admin.customers.index'),
            route('admin.suppliers.index'),
            route('admin.returns.sales'),
            route('admin.returns.purchases'),
        ];

        foreach ($pages as $url) {
            $this->get($url)->assertOk();
        }

        $this->get(route('admin.products.index'))
            ->assertSee('js/number-format.js', false);
    }

    public function test_fmt_qty_helper_formats_thousands(): void
    {
        $this->assertSame('1,000', fmt_qty(1000));
        $this->assertSame('1,000.5', fmt_qty(1000.50));
        $this->assertSame('12,000', fmt_qty(12000.00));
        $this->assertSame('0', fmt_qty(0));
    }
}
