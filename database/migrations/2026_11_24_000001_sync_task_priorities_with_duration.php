<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('tasks')->select(['id', 'created_at', 'deadline'])->orderBy('id')->each(function ($task) {
            $start = $task->created_at
                ? Carbon::parse($task->created_at)->startOfDay()
                : Carbon::now('Asia/Jakarta')->startOfDay();
            $days = max(0, $start->diffInDays(Carbon::parse($task->deadline)->startOfDay()));
            $priority = $days <= 14 ? 'Tinggi' : ($days <= 30 ? 'Sedang' : 'Rendah');

            DB::table('tasks')->where('id', $task->id)->update(['priority' => $priority]);
        });
    }

    public function down(): void
    {
        // The previous priority values are not recoverable from duration alone.
    }
};
