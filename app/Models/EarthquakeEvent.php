<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EarthquakeEvent extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'usgs_id',
        'magnitude',
        'place',
        'depth_km',
        'latitude',
        'longitude',
        'occurred_at',
        'raw_data',
    ];

    protected function casts(): array
    {
        return [
            'magnitude' => 'float',
            'depth_km' => 'float',
            'latitude' => 'float',
            'longitude' => 'float',
            'occurred_at' => 'datetime',
            'raw_data' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function alertLogs(): HasMany
    {
        return $this->hasMany(AlertLog::class);
    }
}
