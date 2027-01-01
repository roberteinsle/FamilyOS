<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Shopping list of a family (#21): what it buys, and every time it was on the list. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shopping_products', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('family_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            // Lower case; the name identifies a product, so two phones cannot create it twice.
            $table->string('name_key', 100);
            $table->string('category', 20);
            // Both are remembered for the next time.
            $table->string('shop', 40)->nullable();
            $table->string('brand', 40)->nullable();
            $table->timestampTz('hidden_at')->nullable();
            $table->timestampsTz();

            $table->unique(['family_id', 'name_key']);
        });

        Schema::create('shopping_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('product_id')->constrained('shopping_products')->cascadeOnDelete();
            $table->unsignedSmallInteger('quantity');
            // Amounts that are no number of packs, e.g. "500 g" from a recipe.
            $table->string('note', 100)->nullable();
            $table->foreignUuid('added_by_id')->nullable()->constrained('members')->nullOnDelete();
            // In the trolley, not paid yet.
            $table->timestampTz('got_at')->nullable();
            // Set when the shopping trip is finished; these rows are the purchase history.
            $table->timestampTz('bought_at')->nullable();
            $table->uuid('trip_id')->nullable()->index();
            $table->timestampsTz();

            $table->index(['product_id', 'bought_at']);
        });

        // At most one current entry per product.
        DB::statement('create unique index shopping_items_current on shopping_items (product_id) where bought_at is null');
    }

    public function down(): void
    {
        Schema::dropIfExists('shopping_items');
        Schema::dropIfExists('shopping_products');
    }
};
