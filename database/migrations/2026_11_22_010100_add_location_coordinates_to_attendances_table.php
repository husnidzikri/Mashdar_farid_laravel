<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('attendances', 'latitude')) {
            Schema::table('attendances', function (Blueprint $table) {
                $table->decimal('latitude', 10, 7)->nullable()->after('attendance_photo');
            });
        }

        if (! Schema::hasColumn('attendances', 'longitude')) {
            Schema::table('attendances', function (Blueprint $table) {
                $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
            });
        }
    }

    public function down(): void
    {
        // Coordinates may have been created by an earlier attendance migration;
        // do not remove shared columns when rolling back this compatibility migration.
    }
};
