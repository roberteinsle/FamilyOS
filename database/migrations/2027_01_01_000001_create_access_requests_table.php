<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // People who ask for an invitation to this instance; an admin decides.
        Schema::create('access_requests', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('first_name', 50);
            $table->string('last_name', 50);
            $table->string('email')->unique();
            $table->string('phone', 30)->nullable();
            $table->text('message');
            $table->string('locale', 5);
            // Invited or declined; the row is deleted some time after this.
            $table->timestampTz('decided_at')->nullable()->index();
            $table->timestampTz('declined_at')->nullable();
            // Only the SHA-256 hash of the token is stored, never the token itself.
            $table->char('token_hash', 64)->nullable()->unique();
            $table->timestampTz('invitation_expires_at')->nullable();
            $table->timestampTz('accepted_at')->nullable();
            $table->timestampsTz();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('access_requests');
    }
};
