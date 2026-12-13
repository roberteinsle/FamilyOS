<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Optional SMTP account of a family for family notifications. Never used for system mail.
        Schema::create('family_mail_settings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('family_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('host', 255);
            $table->unsignedSmallInteger('port');
            $table->string('encryption', 3); // tls (587, STARTTLS) | ssl (465)
            $table->string('username', 255);
            $table->text('password'); // encrypted cast, never returned
            $table->string('from_address', 255);
            $table->string('from_name', 100)->nullable();
            $table->boolean('enabled')->default(true);
            $table->unsignedSmallInteger('daily_limit')->default(50);
            $table->date('sent_on')->nullable();
            $table->unsignedSmallInteger('sent_today')->default(0);
            $table->timestampTz('last_verified_at')->nullable();
            $table->timestampTz('last_failure_at')->nullable();
            $table->timestampsTz();
        });

        // Per account and notification type: push, mail, both or none (default push).
        Schema::create('notification_preferences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 50);
            $table->string('channel', 10);
            $table->timestampsTz();

            $table->unique(['user_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notification_preferences');
        Schema::dropIfExists('family_mail_settings');
    }
};
