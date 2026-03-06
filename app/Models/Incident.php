<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Incident extends Model
{
    protected $fillable = ['service_check_id', 'started_at', 'resolved_at'];

    protected $casts = [
        'started_at' => 'datetime',
        'resolved_at' => 'datetime',
    ];

    public function serviceCheck(): BelongsTo
    {
        return $this->belongsTo(ServiceCheck::class);
    }

    public function isResolved(): bool
    {
        return $this->resolved_at !== null;
    }

    public function durationForHumans(): string
    {
        $end = $this->resolved_at ?? now();

        return $this->started_at->diffForHumans($end, [
            'parts' => 2,
            'join' => true,
            'short' => false,
        ]);
    }
}
