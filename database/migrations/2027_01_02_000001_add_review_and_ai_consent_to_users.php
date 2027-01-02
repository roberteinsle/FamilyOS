<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The sample account for app reviews, and each person's answer whether shared content may go to the family's AI provider. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_review')->default(false);
            $table->boolean('ai_consent')->nullable();
            $table->string('ai_consent_provider', 40)->nullable();
            $table->timestampTz('ai_consent_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['is_review', 'ai_consent', 'ai_consent_provider', 'ai_consent_at']);
        });
    }
};
