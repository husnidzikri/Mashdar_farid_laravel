<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GeofenceSetting extends Model
{
    public const OFFICE_NAME = 'Gramapuri Tamansari, Cibitung';
    public const OFFICE_LATITUDE = -6.23169;
    public const OFFICE_LONGITUDE = 107.06132;

    protected $fillable = [
        'name',
        'latitude',
        'longitude',
        'radius_meters',
        'is_active',
    ];

    protected $casts = [
        'latitude' => 'float',
        'longitude' => 'float',
        'radius_meters' => 'integer',
        'is_active' => 'boolean',
    ];
}
