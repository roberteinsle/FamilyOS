<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The family's own key of an AI provider. Without a row the AI features stay off.
        Schema::create('family_ai_settings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('family_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('provider', 20);
            $table->text('api_key'); // encrypted cast, never returned
            $table->string('last4', 4);
            $table->date('used_on')->nullable();
            $table->unsignedSmallInteger('used_today')->default(0);
            $table->timestampTz('last_verified_at')->nullable();
            $table->timestampsTz();
        });

        // A recipe being read from a link, text or photo. The result is only a draft.
        Schema::create('recipe_imports', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('family_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('member_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 10); // link | text | photo
            $table->string('status', 10); // reading | ready | failed
            $table->string('source_url', 2048)->nullable();
            $table->jsonb('draft')->nullable();
            $table->string('error', 30)->nullable();
            $table->timestampsTz();

            $table->index(['member_id', 'status']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recipe_imports');
        Schema::dropIfExists('family_ai_settings');
    }
};
