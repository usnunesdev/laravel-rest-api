<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 100);
            $table->string('slug', 120)->unique();
            $table->boolean('active')->default(true);
            $table->timestampsTz();
        });

        Schema::create('products', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('sku', 64)->unique();
            $table->string('name', 160);
            $table->integer('price_cents');
            $table->boolean('active')->default(true);
            $table->integer('stock')->default(0);
            $table->timestampsTz();
            $table->index(['category_id', 'active']);
            $table->index(['active', 'name', 'id']);
        });

        DB::statement('ALTER TABLE products ADD CONSTRAINT products_sku_normalized_check CHECK (sku = upper(btrim(sku)))');
        DB::statement('ALTER TABLE products ADD CONSTRAINT products_price_cents_nonnegative_check CHECK (price_cents >= 0)');
        DB::statement('ALTER TABLE products ADD CONSTRAINT products_stock_nonnegative_check CHECK (stock >= 0)');

        Schema::create('stock_movements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('type', 3);
            $table->integer('quantity');
            $table->integer('stock_after');
            $table->string('idempotency_key', 128);
            $table->timestampTz('created_at')->useCurrent();
            $table->unique(['user_id', 'product_id', 'idempotency_key'], 'stock_movements_idempotency_unique');
            $table->index(['product_id', 'created_at', 'id']);
        });

        DB::statement("ALTER TABLE stock_movements ADD CONSTRAINT stock_movements_type_check CHECK (type IN ('in', 'out'))");
        DB::statement('ALTER TABLE stock_movements ADD CONSTRAINT stock_movements_quantity_positive_check CHECK (quantity > 0)');
        DB::statement('ALTER TABLE stock_movements ADD CONSTRAINT stock_movements_stock_after_nonnegative_check CHECK (stock_after >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
        Schema::dropIfExists('products');
        Schema::dropIfExists('categories');
    }
};
