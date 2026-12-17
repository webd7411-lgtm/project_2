<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleHold;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class SaleIntegrityTest extends TestCase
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

    protected function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);
    }

    protected function product(float $quantity): Product
    {
        return Product::create([
            'name'     => 'Integrity Test ' . uniqid(),
            'unit'     => 'pc',
            'quantity' => $quantity,
            'purchase_price' => 50,
            'selling_price'  => 100,
        ]);
    }

    public function test_sale_totals_are_recalculated_on_server(): void
    {
        $this->actingAs($this->admin());
        $product = $this->product(10);
        $account = Account::create(['name' => 'Sale Test ' . uniqid(), 'current_balance' => 0]);

        $response = $this->postJson(route('admin.sales.store'), [
            'sale_date'      => now()->toDateString(),
            'subtotal'       => 99999,
            'discount'       => 0,
            'tax'            => 0,
            'total'          => 99999,
            'paid_amount'    => 200,
            'payment_method' => $account->name,
            'account_id'     => $account->id,
            'items'          => [[
                'product_id' => $product->id,
                'unit'       => 'pc',
                'quantity'   => 2,
                'price'      => 100,
                'total'      => 99999,
            ]],
        ]);

        $response->assertOk()->assertJson(['success' => true]);

        $sale = Sale::latest('id')->first();
        $this->assertSame(200.0, (float) $sale->subtotal);
        $this->assertSame(200.0, (float) $sale->total);
        $this->assertSame(8.0, (float) $product->fresh()->quantity);
        $this->assertSame(200.0, (float) $account->fresh()->current_balance);
    }

    public function test_sale_store_rejects_insufficient_warehouse_stock(): void
    {
        $this->actingAs($this->admin());
        $product = $this->product(0);
        $account = Account::create(['name' => 'Sale Test ' . uniqid(), 'current_balance' => 0]);

        $response = $this->postJson(route('admin.sales.store'), [
            'sale_date'      => now()->toDateString(),
            'subtotal'       => 100,
            'discount'       => 0,
            'tax'            => 0,
            'total'          => 100,
            'paid_amount'    => 100,
            'payment_method' => $account->name,
            'account_id'     => $account->id,
            'items'          => [[
                'product_id' => $product->id,
                'unit'       => 'pc',
                'quantity'   => 1,
                'price'      => 100,
                'total'      => 100,
            ]],
        ]);

        $response->assertStatus(422)->assertJson(['success' => false]);
        $this->assertSame(0, Sale::count());
    }

    public function test_hold_sale_is_saved_listed_and_deleted(): void
    {
        $this->actingAs($this->admin());
        $product = $this->product(5);

        $this->postJson(route('admin.sales.hold'), [
            'items' => [[
                'product_id' => $product->id,
                'quantity'   => 2,
                'price'      => 100,
                'discount'   => 10,
                'unit'       => 'pc',
            ]],
        ])->assertOk()->assertJson(['success' => true]);

        $hold = SaleHold::latest('id')->first();
        $this->assertNotNull($hold);
        $this->assertSame(190.0, (float) $hold->total);

        $this->getJson(route('admin.sales.held'))
            ->assertOk()
            ->assertJsonCount(1, 'holds');

        $this->getJson(route('admin.sales.held.show', $hold))
            ->assertOk()
            ->assertJsonPath('hold.id', $hold->id);

        $this->deleteJson(route('admin.sales.held.destroy', $hold))->assertOk();
        $this->assertNull(SaleHold::find($hold->id));
    }

    public function test_pos_lists_zero_stock_products_and_allows_sale(): void
    {
        $this->actingAs($this->admin());
        $product = $this->product(0);
        $account = Account::create(['name' => 'Sale Test ' . uniqid(), 'current_balance' => 0]);

        $this->get(route('admin.sales.pos'))
            ->assertOk()
            ->assertSee($product->name);

        $this->postJson(route('admin.sales.store'), [
            'sale_date'             => now()->toDateString(),
            'subtotal'              => 100,
            'discount'              => 0,
            'tax'                   => 0,
            'total'                 => 100,
            'paid_amount'           => 100,
            'payment_method'        => $account->name,
            'account_id'            => $account->id,
            'allow_negative_stock'  => true,
            'items'                 => [[
                'product_id' => $product->id,
                'unit'       => 'pc',
                'quantity'   => 1,
                'price'      => 100,
                'total'      => 100,
            ]],
        ])->assertOk()->assertJson(['success' => true]);

        $this->assertSame(-1.0, (float) $product->fresh()->quantity);
    }

    public function test_sale_cancel_keeps_customer_recovery_vouchers(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);
        $product = $this->product(10);
        $account = Account::create(['name' => 'Cancel Test ' . uniqid(), 'current_balance' => 0]);

        $this->postJson(route('admin.sales.store'), [
            'sale_date'      => now()->toDateString(),
            'subtotal'       => 200,
            'discount'       => 0,
            'tax'            => 0,
            'total'          => 200,
            'paid_amount'    => 200,
            'payment_method' => $account->name,
            'account_id'     => $account->id,
            'items'          => [[
                'product_id' => $product->id,
                'unit'       => 'pc',
                'quantity'   => 2,
                'price'      => 100,
                'total'      => 200,
            ]],
        ])->assertOk();

        $sale = Sale::latest('id')->first();

        // A later recovery recorded against the same invoice reference.
        \App\Models\FinanceTransaction::create([
            'voucher_number'   => \App\Models\FinanceTransaction::generateVoucherNumber('payment_in'),
            'type'             => 'payment_in',
            'category'         => 'customer_payment',
            'account_id'       => $account->id,
            'customer_id'      => null,
            'amount'           => 50,
            'payment_method'   => $account->name,
            'payment_date'     => now()->toDateString(),
            'reference_number' => $sale->invoice_number,
            'user_id'          => $admin->id,
        ]);
        $account->credit(50);

        $this->delete(route('admin.sales.destroy', $sale), [
            'admin_password'      => 'password',
            'cancellation_reason' => 'Customer cancelled the order',
        ])->assertRedirect();

        $this->assertTrue((bool) $sale->fresh()->is_cancelled);
        $this->assertDatabaseHas('finance_transactions', [
            'category'         => 'customer_payment',
            'reference_number' => $sale->invoice_number,
        ]);
        $this->assertDatabaseMissing('finance_transactions', [
            'category' => 'pos_sale',
            'sale_id'  => $sale->id,
        ]);
        // 200 credited by the sale, 50 recovered, 200 reverted -> 50 left.
        $this->assertSame(50.0, (float) $account->fresh()->current_balance);
    }

    public function test_product_with_history_cannot_be_deleted(): void
    {
        $this->actingAs($this->admin());
        $product = $this->product(10);
        $account = Account::create(['name' => 'Sale Test ' . uniqid(), 'current_balance' => 0]);

        $this->postJson(route('admin.sales.store'), [
            'sale_date'      => now()->toDateString(),
            'subtotal'       => 100,
            'discount'       => 0,
            'tax'            => 0,
            'total'          => 100,
            'paid_amount'    => 100,
            'payment_method' => $account->name,
            'account_id'     => $account->id,
            'items'          => [[
                'product_id' => $product->id,
                'unit'       => 'pc',
                'quantity'   => 1,
                'price'      => 100,
                'total'      => 100,
            ]],
        ])->assertOk();

        $this->delete(route('admin.products.destroy', $product))->assertRedirect();
        $this->assertNotNull(Product::find($product->id));
    }

    public function test_unused_product_can_still_be_deleted(): void
    {
        $this->actingAs($this->admin());
        $product = $this->product(0);

        $this->delete(route('admin.products.destroy', $product))->assertRedirect();
        $this->assertNull(Product::find($product->id));
    }
}
