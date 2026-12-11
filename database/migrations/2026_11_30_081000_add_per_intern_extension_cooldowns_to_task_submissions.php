<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('task_submissions', function (Blueprint $table) {
            $table->timestamp('duration_extension_rejected_at')->nullable();
            $table->text('duration_extension_rejection_reason')->nullable();
        });

        $internColumn = Schema::hasColumn('task_submissions', 'intern_id') ? 'intern_id' : 'user_id';
        if (! Schema::hasColumn('task_submissions', $internColumn)) {
            throw new \RuntimeException('The task_submissions table has no intern/user column.');
        }

        $rejectedTasks = DB::table('tasks')
            ->where('duration_extension_status', 'Perpanjangan Ditolak')
            ->whereNotNull('duration_extension_rejected_at')
            ->whereNotNull('duration_extension_requested_by')
            ->orderBy('id')
            ->get([
                'id',
                'duration_extension_requested_by',
                'duration_extension_rejected_at',
                'duration_extension_rejection_reason',
            ]);

        foreach ($rejectedTasks as $task) {
            DB::table('task_submissions')
                ->where('task_id', $task->id)
                ->where($internColumn, $task->duration_extension_requested_by)
                ->update([
                    'duration_extension_rejected_at' => $task->duration_extension_rejected_at,
                    'duration_extension_rejection_reason' => $task->duration_extension_rejection_reason,
                ]);
        }
    }

    public function down(): void
    {
        Schema::table('task_submissions', function (Blueprint $table) {
            $table->dropColumn([
                'duration_extension_rejected_at',
                'duration_extension_rejection_reason',
            ]);
        });
    }
};
