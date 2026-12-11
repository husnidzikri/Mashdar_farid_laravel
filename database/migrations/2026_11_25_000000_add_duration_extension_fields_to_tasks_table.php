<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->string('duration_extension_status', 40)->nullable()->after('deadline');
            $table->date('duration_extension_requested_deadline')->nullable()->after('duration_extension_status');
            $table->text('duration_extension_reason')->nullable()->after('duration_extension_requested_deadline');
            $table->text('duration_extension_rejection_reason')->nullable()->after('duration_extension_reason');
            $table->foreignId('duration_extension_requested_by')->nullable()->after('duration_extension_rejection_reason')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropForeign(['duration_extension_requested_by']);
            $table->dropColumn([
                'duration_extension_status',
                'duration_extension_requested_deadline',
                'duration_extension_reason',
                'duration_extension_rejection_reason',
                'duration_extension_requested_by',
            ]);
        });
    }
};
