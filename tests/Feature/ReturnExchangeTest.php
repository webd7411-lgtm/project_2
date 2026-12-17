<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductReturn;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ReturnExchangeTest extends TestCase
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
            'name'     => 'Exchange Test ' . uniqid(),
            'unit'     => 'pc',
            'quantity' => $quantity,
        ]);
    }

    protected function line(Product $product, float $qty, float $amount): array
    {
        return [
            'product_id' => $product->id,
            'variant_id' => null,
            'unit'       => $product->unit ?: 'pc',
            'quantity'   => $qty,
            'price'      => $qty > 0 ? $amount / $qty : 0,
            'amount'     => $amount,
        ];
    }

    public function test_new_return_and_exchange_pages_render(): void
    {
        $this->actingAs($this->admin());

        $this->get(route('admin.returns.sales.new'))->assertOk();
        $this->get(route('admin.returns.sales.exchange'))->assertOk();
        $this->get(route('admin.returns.purchases.new'))->assertOk();
        $this->get(route('admin.returns.purchases.exchange'))->assertOk();
        $this->get(route('admin.returns.sales'))->assertOk();
        $this->get(route('admin.returns.purchases'))->assertOk();
    }

    public function test_new_sale_return_without_bill_adds_stock_and_records_refund(): void
    {
        $this->actingAs($this->admin());
        $product = $this->product(5);
        $account = Account::create(['name' => 'Return Test ' . uniqid(), 'current_balance' => 1000]);
        $customer = Customer::create(['name' => 'Customer ' . uniqid()]);

        $this->post(route('admin.returns.sales.new.store'), [
            'customer_id'  => $customer->id,
            'return_date'  => now()->toDateString(),
            'account_id'   => $account->id,
            'settlement'   => 'cash',
            'reason'       => 'Without bill test',
            'items'        => [$this->line($product, 2, 200)],
        ])->assertRedirect(route('admin.returns.sales'));

        $return = ProductReturn::where('kind', 'new')->where('type', 'Sale')->firstOrFail();
        $this->assertSame(0, (int) $return->reference_id);
        $this->assertSame('in', $return->direction);
        $this->assertStringStartsWith('RSN-', $return->return_number);
        $this->assertEquals(7, (float) $product->fresh()->quantity);
        $this->assertEquals(800, (float) $account->fresh()->current_balance);
        $this->assertDatabaseHas('finance_transactions', [
            'reference_number' => $return->return_number,
            'type'             => 'payment_out',
        ]);
    }

    public function test_new_purchase_return_without_bill_deducts_stock_and_adjusts_supplier_due(): void
    {
        $this->actingAs($this->admin());
        $product = $this->product(10);
        $supplier = Supplier::create(['name' => 'Supplier ' . uniqid(), 'balance' => 0]);

        $this->post(route('admin.returns.purchases.new.store'), [
            'supplier_id' => $supplier->id,
            'return_date' => now()->toDateString(),
            'settlement'  => 'due',
            'reason'      => 'Damaged goods',
            'items'       => [$this->line($product, 3, 300)],
        ])->assertRedirect(route('admin.returns.purchases'));

        $return = ProductReturn::where('kind', 'new')->where('type', 'Purchase')->firstOrFail();
        $this->assertSame('out', $return->direction);
        $this->assertStringStartsWith('RPN-', $return->return_number);
        $this->assertEquals(7, (float) $product->fresh()->quantity);
        $this->assertEquals(-300, (float) $supplier->fresh()->balance);
    }

    public function test_sale_exchange_moves_stock_both_ways_and_settles_difference(): void
    {
        $this->actingAs($this->admin());
        $returned = $this->product(5);
        $given = $this->product(4);
        $customer = Customer::create(['name' => 'Customer ' . uniqid(), 'balance' => 0]);

        $this->post(route('admin.returns.sales.exchange.store'), [
            'customer_id'   => $customer->id,
            'exchange_date' => now()->toDateString(),
            'settlement'    => 'due',
            'reason'        => 'Size exchange',
            'return_items'  => [$this->line($returned, 2, 600)],
            'given_items'   => [$this->line($given, 1, 400)],
        ])->assertRedirect(route('admin.returns.sales'));

        $rows = ProductReturn::where('kind', 'exchange')->where('type', 'Sale')->get();
        $this->assertCount(2, $rows);
        $this->assertSame($rows[0]->exchange_number, $rows[1]->exchange_number);
        $this->assertEquals(7, (float) $returned->fresh()->quantity);
        $this->assertEquals(3, (float) $given->fresh()->quantity);
        // difference = 400 - 600 = -200, customer dues reduced by 200.
        $this->assertEquals(-200, (float) $customer->fresh()->balance);
    }

    public function test_purchase_exchange_moves_stock_both_ways(): void
    {
        $this->actingAs($this->admin());
        $returned = $this->product(10);
        $given = $this->product(2);
        $supplier = Supplier::create(['name' => 'Supplier ' . uniqid(), 'balance' => 0]);

        $this->post(route('admin.returns.purchases.exchange.store'), [
            'supplier_id'   => $supplier->id,
            'exchange_date' => now()->toDateString(),
            'settlement'    => 'due',
            'reason'        => 'Wrong supply',
            'return_items'  => [$this->line($returned, 4, 400)],
            'given_items'   => [$this->line($given, 2, 500)],
        ])->assertRedirect(route('admin.returns.purchases'));

        $rows = ProductReturn::where('kind', 'exchange')->where('type', 'Purchase')->get();
        $this->assertCount(2, $rows);
        $this->assertEquals(6, (float) $returned->fresh()->quantity);
        $this->assertEquals(4, (float) $given->fresh()->quantity);
        // difference = 500 - 400 = +100, supplier dues increased by 100.
        $this->assertEquals(100, (float) $supplier->fresh()->balance);
    }
}
