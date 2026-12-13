<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestampsTz();
        });
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('prefecture', 10);
            $table->softDeletesTz();
            $table->timestampsTz();
        });
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('sku')->unique();
            $table->string('name');
            $table->text('description')->nullable();
            $table->integer('price')->comment('JPY');
            $table->integer('stock')->default(0);
            $table->integer('lock_version')->default(0)->comment('Application must compare and increment for optimistic locking');
            $table->boolean('is_active')->default(true);
            $table->jsonb('attributes')->nullable();
            $table->timestampsTz();
            $table->index('category_id');
        });
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->string('order_number')->unique();
            $table->string('status', 20);
            $table->bigInteger('total_amount');
            $table->timestampTz('ordered_at');
            $table->timestampTz('shipped_at')->nullable();
            $table->timestampsTz();
            $table->index('customer_id');
            // Composite and partial indexes are deliberately left for performance exercises.
        });
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->integer('quantity');
            $table->integer('unit_price')->comment('Price at purchase, JPY');
            $table->timestampsTz();
            $table->unique(['order_id', 'product_id']);
            $table->index('product_id');
        });
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->string('idempotency_key')->unique();
            $table->bigInteger('amount');
            $table->string('status', 20);
            $table->timestampTz('paid_at')->nullable();
            $table->timestampsTz();
            $table->index('order_id');
        });
        Schema::create('accounts', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->bigInteger('balance')->default(0);
            $table->integer('lock_version')->default(0);
            $table->timestampsTz();
        });
        Schema::create('transfers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('from_account_id')->constrained('accounts')->restrictOnDelete();
            $table->foreignId('to_account_id')->constrained('accounts')->restrictOnDelete();
            $table->bigInteger('amount');
            $table->string('idempotency_key')->unique();
            $table->timestampsTz();
            $table->index('from_account_id');
            $table->index('to_account_id');
        });
        Schema::create('inventory_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->restrictOnDelete();
            $table->integer('quantity_delta');
            $table->string('reason', 20);
            $table->timestampsTz();
            $table->index('product_id');
            $table->index('order_id');
        });
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE products ADD CONSTRAINT products_values_check CHECK (price >= 0 AND stock >= 0 AND lock_version >= 0)');
            DB::statement("ALTER TABLE orders ADD CONSTRAINT orders_values_check CHECK (total_amount >= 0 AND status IN ('pending', 'paid', 'shipped', 'cancelled'))");
            DB::statement('ALTER TABLE order_items ADD CONSTRAINT order_items_values_check CHECK (quantity > 0 AND unit_price >= 0)');
            DB::statement("ALTER TABLE payments ADD CONSTRAINT payments_values_check CHECK (amount > 0 AND status IN ('pending', 'succeeded', 'failed'))");
            DB::statement('ALTER TABLE accounts ADD CONSTRAINT accounts_values_check CHECK (balance >= 0 AND lock_version >= 0)');
            DB::statement('ALTER TABLE transfers ADD CONSTRAINT transfers_values_check CHECK (amount > 0 AND from_account_id <> to_account_id)');
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (['inventory_movements', 'transfers', 'accounts', 'payments', 'order_items', 'orders', 'products', 'customers', 'categories'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
