<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The picture of the page or video (WebP, base64) until the recipe is saved. Kept in the
        // row, so it disappears with the draft, the member or the family without a file to clean up.
        Schema::table('recipe_imports', fn (Blueprint $table) => $table->text('image')->nullable());
    }

    public function down(): void
    {
        Schema::table('recipe_imports', fn (Blueprint $table) => $table->dropColumn('image'));
    }
};
