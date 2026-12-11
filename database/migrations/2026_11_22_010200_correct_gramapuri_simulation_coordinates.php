<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('geofence_settings')
            ->where('id', 1)
            ->where('name', 'Gramapuri Tamansari (Simulasi)')
            ->update([
                'latitude' => -6.2316900,
                'longitude' => 107.0613200,
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        DB::table('geofence_settings')
            ->where('id', 1)
            ->where('name', 'Gramapuri Tamansari (Simulasi)')
            ->update([
                'latitude' => -6.2526000,
                'longitude' => 107.0498000,
                'updated_at' => now(),
            ]);
    }
};
