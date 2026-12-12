<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Imprint, privacy policy and terms of the instance, written by its operator
        // in the admin area. Kept in the database so no operator data lands in the repository.
        Schema::create('legal_pages', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type', 20);
            $table->string('locale', 5);
            $table->text('content');
            $table->timestampsTz();

            $table->unique(['type', 'locale']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('legal_pages');
    }
};
