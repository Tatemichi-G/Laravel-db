<?php

namespace Tests\Feature;

use Database\Seeders\DbPracticeSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class DbPracticeTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_seeded_orders_match_their_items_and_payments(): void
    {
        config(['db-practice.customers' => 50, 'db-practice.products' => 40, 'db-practice.orders' => 501]);

        $this->seed(DbPracticeSeeder::class);

        $this->assertDatabaseCount('orders', 501);
        $this->assertDatabaseCount('order_items', 1503);
        $this->assertDatabaseCount('payments', 451);
        $this->assertDatabaseCount('accounts', 10);
        $this->assertDatabaseCount('transfers', 0);
        $this->assertSame(0, DB::table('orders')->whereRaw('total_amount <> (SELECT SUM(quantity * unit_price) FROM order_items WHERE order_items.order_id = orders.id)')->count());
        $this->assertSame(0, DB::table('payments')->join('orders', 'orders.id', '=', 'payments.order_id')->whereColumn('amount', '<>', 'total_amount')->count());
        $this->assertDatabaseHas('products', ['id' => 20, 'category_id' => null, 'stock' => 0, 'description' => null]);
        $this->assertSame(0, DB::table('products')->where('category_id', 10)->count());
        $this->assertSame(0, DB::table('orders')->where('customer_id', 50)->count());
        $this->assertSame(0, DB::table('order_items')->where('product_id', 40)->count());
    }

    public function test_reseeding_refuses_to_overwrite_existing_data(): void
    {
        config(['db-practice.customers' => 10, 'db-practice.products' => 10, 'db-practice.orders' => 10]);
        $this->seed(DbPracticeSeeder::class);

        try {
            $this->seed(DbPracticeSeeder::class);
            $this->fail('Reseeding should refuse existing data.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('not empty', $exception->getMessage());
        }

        $this->assertDatabaseCount('orders', 10);
    }

    public function test_invalid_counts_are_rejected_before_inserting_data(): void
    {
        config(['db-practice.customers' => 0]);
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('at least 10');

        $this->seed(DbPracticeSeeder::class);
    }
}
