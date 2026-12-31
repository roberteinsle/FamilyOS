<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pictures created by AI are labelled wherever the recipe is shown.
        foreach (['recipes', 'recipe_imports'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->boolean('image_generated')->default(false));
        }
    }

    public function down(): void
    {
        foreach (['recipes', 'recipe_imports'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropColumn('image_generated'));
        }
    }
};
