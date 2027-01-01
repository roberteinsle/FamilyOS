<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // People confirm their address before an admin hears about the request.
        Schema::table('access_requests', function (Blueprint $table) {
            $table->timestampTz('confirmed_at')->nullable();
            // Only the SHA-256 hash of the token is stored, never the token itself.
            $table->char('confirmation_hash', 64)->nullable()->unique();
            $table->timestampTz('confirmation_expires_at')->nullable();
        });

        // Admins already know about the requests from before this change.
        DB::table('access_requests')->update(['confirmed_at' => DB::raw('created_at')]);
    }

    public function down(): void
    {
        Schema::table('access_requests', function (Blueprint $table) {
            $table->dropColumn(['confirmed_at', 'confirmation_hash', 'confirmation_expires_at']);
        });
    }
};
