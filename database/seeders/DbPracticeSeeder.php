<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DbPracticeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Practice data requires a local/testing environment.');
        }
        $customers = (int) config('db-practice.customers');
        $products = (int) config('db-practice.products');
        $orders = (int) config('db-practice.orders');
        if (min($customers, $products, $orders) < 10) {
            throw new RuntimeException('Each data count must be at least 10.');
        }
        $tables = ['categories', 'customers', 'products', 'orders', 'order_items', 'payments', 'accounts', 'transfers', 'inventory_movements'];
        DB::transaction(function () use ($tables, $customers, $products, $orders): void {
            foreach ($tables as $table) {
                if (DB::table($table)->exists()) {
                    throw new RuntimeException("{$table} is not empty; existing data will not be overwritten.");
                }
            }
            $stamp = ['created_at' => '2026-01-01 00:00:00', 'updated_at' => '2026-01-01 00:00:00'];
            foreach (['文房具', 'バッグ', '食器', '家電', '食品', '衣類', '書籍', '家具', 'スポーツ', '商品未登録'] as $index => $name) {
                DB::table('categories')->insert(['id' => $index + 1, 'name' => $name] + $stamp);
            }
            $this->insertRows('customers', $customers, fn (int $id): array => [
                'id' => $id, 'name' => "顧客{$id}", 'email' => "customer{$id}@example.test",
                'prefecture' => ['東京都', '大阪府', '北海道', '福岡県', '愛知県'][$id % 5],
                'deleted_at' => $id % 50 === 0 ? '2026-06-01 00:00:00' : null,
            ] + $stamp);
            $this->insertRows('products', $products, fn (int $id): array => [
                'id' => $id, 'category_id' => $id % 20 === 0 ? null : ($id % 9) + 1,
                'sku' => sprintf('SKU-%07d', $id),
                'image_url' => "https://picsum.photos/seed/product-{$id}/400/300",
                'name' => ['ノート', 'ペン', 'リュック', 'マグカップ', '付箋'][$id % 5]." {$id}",
                'description' => $id % 4 === 0 ? null : str_repeat("商品{$id}の説明。", 12),
                'price' => $this->price($id), 'stock' => $id % 10 === 0 ? 0 : 100 + ($id % 100),
                'lock_version' => 0, 'is_active' => $id % 15 !== 0,
                'attributes' => json_encode(['color' => ['red', 'blue', 'black'][$id % 3], 'weight_g' => 100 + $id % 2000], JSON_THROW_ON_ERROR),
            ] + $stamp);
            $base = strtotime('2024-01-01 00:00:00 UTC');
            for ($start = 1; $start <= $orders; $start += 500) {
                $orderRows = $itemRows = $paymentRows = [];
                for ($id = $start; $id <= min($orders, $start + 499); $id++) {
                    $orderedAt = gmdate('Y-m-d H:i:s', $base + (($id * 7919) % 63072000));
                    $status = match (true) {
                        $id % 100 === 0 => 'pending',
                        $id % 10 === 0 => 'cancelled',
                        $id % 5 === 0 => 'paid',
                        default => 'shipped',
                    };
                    $total = 0;
                    for ($line = 0; $line < 3; $line++) {
                        $productId = (($id * 17 + $line * 7) % ($products - 1)) + 1;
                        $quantity = 1 + ($id + $line) % 3;
                        $price = $this->price($productId);
                        $total += $price * $quantity;
                        $itemRows[] = ['order_id' => $id, 'product_id' => $productId, 'quantity' => $quantity, 'unit_price' => $price, 'created_at' => $orderedAt, 'updated_at' => $orderedAt];
                    }
                    $orderRows[] = [
                        'id' => $id, 'customer_id' => $id % 10 < 7 ? 1 + ($id % 10) : 1 + (($id * 31) % ($customers - 1)),
                        'order_number' => sprintf('ORD-%09d', $id), 'status' => $status, 'total_amount' => $total,
                        'ordered_at' => $orderedAt,
                        'shipped_at' => $status === 'shipped' ? gmdate('Y-m-d H:i:s', strtotime($orderedAt.' UTC') + 86400) : null,
                        'created_at' => $orderedAt, 'updated_at' => $orderedAt,
                    ];
                    if (in_array($status, ['paid', 'shipped'], true)) {
                        $paymentRows[] = ['order_id' => $id, 'idempotency_key' => "payment-{$id}", 'amount' => $total, 'status' => 'succeeded', 'paid_at' => $orderedAt, 'created_at' => $orderedAt, 'updated_at' => $orderedAt];
                    }
                }
                DB::table('orders')->insert($orderRows);
                DB::table('order_items')->insert($itemRows);
                if ($paymentRows !== []) {
                    DB::table('payments')->insert($paymentRows);
                }
            }
            $this->insertRows('accounts', 10, fn (int $id): array => ['id' => $id, 'name' => "口座{$id}", 'balance' => 100000, 'lock_version' => 0] + $stamp);
            // Opening balances are after historical orders, not a replay of those orders.
            $this->insertRows('inventory_movements', $products, fn (int $id): array => [
                'product_id' => $id, 'order_id' => null,
                'quantity_delta' => $id % 10 === 0 ? 0 : 100 + ($id % 100), 'reason' => 'opening',
            ] + $stamp);
            if (DB::getDriverName() === 'pgsql') {
                foreach ($tables as $table) {
                    DB::select("SELECT setval(pg_get_serial_sequence('{$table}', 'id'), COALESCE(MAX(id), 1), MAX(id) IS NOT NULL) FROM {$table}");
                }
            }
        });
        if (DB::getDriverName() === 'pgsql') {
            foreach ($tables as $table) {
                DB::statement("ANALYZE {$table}");
            }
        }
        $this->command?->info("Seeded {$customers} customers, {$products} products, {$orders} orders and ".($orders * 3).' order items.');
    }

    private function price(int $id): int
    {
        return 100 + (($id * 137) % 49900);
    }

    private function insertRows(string $table, int $count, callable $makeRow): void
    {
        for ($start = 1; $start <= $count; $start += 500) {
            $rows = [];
            for ($id = $start; $id <= min($count, $start + 499); $id++) {
                $rows[] = $makeRow($id);
            }
            DB::table($table)->insert($rows);
        }
    }
}
