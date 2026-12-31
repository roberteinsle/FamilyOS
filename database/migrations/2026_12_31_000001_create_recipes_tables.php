<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Recipes of a family (#22): recipe, ingredients and one rating per member. */
return new class extends Migration
{
    public function up(): void
    {
        // UUID chosen by the client (offline), updated_at/deleted_at for sync.
        Schema::create('recipes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('family_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('created_by_id')->nullable()->constrained('members')->nullOnDelete();
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->string('source_url', 2048)->nullable();
            $table->string('category', 20);
            $table->unsignedSmallInteger('portions');
            $table->unsignedSmallInteger('prep_minutes')->nullable();
            // Always replaced as a whole and never used on their own.
            $table->jsonb('steps');
            $table->jsonb('tags');
            // Names the files on the private disk "recipe-images"; a new photo gets a new id.
            $table->uuid('image_id')->nullable();
            $table->timestampsTz();
            $table->softDeletesTz();

            $table->index(['family_id', 'updated_at']);
        });

        Schema::create('recipe_ingredients', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('recipe_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->decimal('amount', 10, 2)->nullable();
            $table->string('unit', 50)->nullable();
            $table->string('name', 255);
            $table->string('note', 255)->nullable();
            $table->timestampsTz();

            $table->index(['recipe_id', 'position']);
        });

        Schema::create('recipe_ratings', function (Blueprint $table) {
            $table->foreignUuid('recipe_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('member_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('stars');
            $table->timestampsTz();

            $table->primary(['recipe_id', 'member_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recipe_ratings');
        Schema::dropIfExists('recipe_ingredients');
        Schema::dropIfExists('recipes');
    }
};
