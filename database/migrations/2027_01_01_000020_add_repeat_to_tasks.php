<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Repeating tasks: ticking one off creates the next one, which remembers where it came from. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->unsignedSmallInteger('repeat_days')->nullable();
            $table->foreignUuid('repeated_from_id')->nullable()->index()->constrained('tasks')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropConstrainedForeignId('repeated_from_id');
            $table->dropColumn('repeat_days');
        });
    }
};
