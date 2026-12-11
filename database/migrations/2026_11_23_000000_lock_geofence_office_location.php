<?php

use App\Models\GeofenceSetting;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('geofence_settings')->where('id', 1)->update([
            'name' => GeofenceSetting::OFFICE_NAME,
            'latitude' => GeofenceSetting::OFFICE_LATITUDE,
            'longitude' => GeofenceSetting::OFFICE_LONGITUDE,
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        // Lokasi kantor tetap merupakan aturan aplikasi dan tidak dikembalikan.
    }
};
