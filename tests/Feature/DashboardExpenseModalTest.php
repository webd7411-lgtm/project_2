<?php

namespace Tests\Feature;

use App\Models\Account;
use App\Models\Expense;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DashboardExpenseModalTest extends TestCase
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

    public function test_dashboard_expense_button_opens_modal_and_saves_expense(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);
        $account = Account::create(['name' => 'Modal Test ' . uniqid(), 'current_balance' => 1000]);

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));
        $response->assertOk();
        $response->assertSee('data-bs-target="#dashboardExpenseModal"', false);
        $response->assertSee('id="dashboardExpenseForm"', false);
        $response->assertDontSee('href="' . route('admin.expenses.create') . '"', false);

        $this->post(route('admin.expenses.store'), [
            'category'     => 'Tea & Refreshment',
            'account_id'   => $account->id,
            'amount'       => 150,
            'expense_date' => now()->toDateString(),
            'description'  => 'Dashboard modal test',
        ])->assertRedirect(route('admin.expenses.index'));

        $this->assertDatabaseHas('expenses', ['category' => 'Tea & Refreshment', 'amount' => 150]);
        $this->assertEquals(850, (float) $account->fresh()->current_balance);
    }
}
