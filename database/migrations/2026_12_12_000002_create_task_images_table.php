<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Photos attached to tasks (#29). The files live on the private disk
 * "task-images"; rows and files are removed together by TaskImageService.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('task_images', function (Blueprint $table) {
            // UUID chosen by the client, so a replayed upload is recognised.
            $table->uuid('id')->primary();
            $table->foreignUuid('task_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('created_by_id')->nullable()->constrained('members')->nullOnDelete();
            $table->string('path', 255);
            $table->unsignedInteger('size');
            $table->unsignedSmallInteger('width');
            $table->unsignedSmallInteger('height');
            $table->timestampsTz();

            $table->index(['task_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('task_images');
    }
};
