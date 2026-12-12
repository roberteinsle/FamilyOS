<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Richer tasks (#29): several assignees instead of one, subtasks and pinning.
 * Every change to assignees or subtasks also touches tasks.updated_at, so
 * offline clients sync the whole task again.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('task_assignees', function (Blueprint $table) {
            $table->foreignUuid('task_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('member_id')->constrained()->cascadeOnDelete();
            $table->timestampsTz();

            $table->primary(['task_id', 'member_id']);
            $table->index('member_id');
        });

        // Keep the existing single assignments.
        DB::table('task_assignees')->insertUsing(
            ['task_id', 'member_id', 'created_at', 'updated_at'],
            DB::table('tasks')->whereNotNull('assignee_id')->select('id', 'assignee_id', 'created_at', 'updated_at'),
        );

        Schema::table('tasks', function (Blueprint $table) {
            $table->dropConstrainedForeignId('assignee_id');
            $table->timestampTz('pinned_at')->nullable();
        });

        // UUID chosen by the client (offline), soft deletes like tasks.
        Schema::create('task_subtasks', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('task_id')->constrained()->cascadeOnDelete();
            $table->string('title', 200);
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestampTz('completed_at')->nullable();
            $table->foreignUuid('completed_by_id')->nullable()->constrained('members')->nullOnDelete();
            $table->timestampsTz();
            $table->softDeletesTz();

            $table->index(['task_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('task_subtasks');

        Schema::table('tasks', function (Blueprint $table) {
            $table->dropColumn('pinned_at');
            $table->foreignUuid('assignee_id')->nullable()->constrained('members')->nullOnDelete();
        });

        DB::table('task_assignees')->orderBy('task_id')->each(function (object $row) {
            DB::table('tasks')->where('id', $row->task_id)->whereNull('assignee_id')->update(['assignee_id' => $row->member_id]);
        });

        Schema::dropIfExists('task_assignees');
    }
};
