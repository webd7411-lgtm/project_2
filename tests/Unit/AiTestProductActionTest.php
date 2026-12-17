<?php

namespace Tests\Unit;

use App\Services\AiExtendedActionService;
use App\Services\AiPermissionService;
use App\Services\AiRecordResolver;
use App\Services\InventoryService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AiTestProductActionTest extends TestCase
{
    protected AiExtendedActionService $actions;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'database.default' => 'sqlite',
            'database.connections.sqlite.database' => ':memory:',
        ]);
        DB::purge('sqlite');

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name');
        });

        $this->actions = new AiExtendedActionService(
            $this->createMock(InventoryService::class),
            $this->createMock(AiPermissionService::class),
            $this->createMock(AiRecordResolver::class)
        );
    }

    public function test_it_prepares_ten_test_products_with_generated_defaults(): void
    {
        $proposal = $this->actions->prepare('create_test_products', []);

        $this->assertSame('create_test_products', $proposal['type']);
        $this->assertCount(10, $proposal['payload']['products']);
        $this->assertSame('Test Product 01', $proposal['payload']['products'][0]['name']);
        $this->assertSame(100, $proposal['payload']['products'][0]['selling_price']);
        $this->assertSame(50, $proposal['payload']['products'][0]['purchase_price']);
        $this->assertSame(0, $proposal['payload']['products'][0]['quantity']);
    }

    public function test_it_skips_names_already_used_and_rejects_counts_over_limit(): void
    {
        DB::table('products')->insert(['name' => 'Test Product 01']);

        $proposal = $this->actions->prepare('create_test_products', ['count' => 2]);
        $this->assertSame('Test Product 02', $proposal['payload']['products'][0]['name']);
        $this->assertSame('Test Product 03', $proposal['payload']['products'][1]['name']);

        $this->expectException(\RuntimeException::class);
        $this->actions->prepare('create_test_products', ['count' => 21]);
    }
}
