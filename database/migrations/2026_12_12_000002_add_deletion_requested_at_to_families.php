<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A parent asked to delete the family; it is purged for good after the grace period.
        Schema::table('families', function (Blueprint $table) {
            $table->timestampTz('deletion_requested_at')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('families', function (Blueprint $table) {
            $table->dropColumn('deletion_requested_at');
        });
    }
};
