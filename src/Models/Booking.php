<?php

namespace EduLazaro\WireSchedule\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Booking extends Model
{
    protected $guarded = [];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'meta' => 'array',
    ];

    public function getTable()
    {
        return config('wireschedule.table', 'wireschedule_bookings');
    }

    public function booker(): MorphTo
    {
        return $this->morphTo();
    }

    public function scopeConfirmed($query)
    {
        return $query->where('status', 'confirmed');
    }

    public function scopeOfType($query, string $type)
    {
        return $query->where('event_type', $type);
    }

    public function scopeUpcoming($query)
    {
        return $query->where('starts_at', '>=', now());
    }
}
