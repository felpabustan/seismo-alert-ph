<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AlertLog extends Model
{
    protected $fillable = [
        'user_id',
        'earthquake_event_id',
        'notified_numbers',
        'sent_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'notified_numbers' => 'array',
            'sent_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function earthquakeEvent(): BelongsTo
    {
        return $this->belongsTo(EarthquakeEvent::class);
    }
}
