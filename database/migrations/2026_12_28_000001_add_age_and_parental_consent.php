<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // When the person confirmed the minimum age; never a date of birth. Null: older account or parental consent.
            $table->timestampTz('age_confirmed_at')->nullable();
        });

        Schema::table('invitations', function (Blueprint $table) {
            // When the inviting parent (invited_by_id) agreed to an account for a child.
            $table->timestampTz('parental_consent_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('age_confirmed_at'));
        Schema::table('invitations', fn (Blueprint $table) => $table->dropColumn('parental_consent_at'));
    }
};
