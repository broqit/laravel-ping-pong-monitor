<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CheckResult extends Model
{
    public $timestamps = false;

    protected $fillable = ['service_check_id', 'status', 'response_time_ms', 'message', 'checked_at'];

    protected $casts = [
        'checked_at' => 'datetime',
        'response_time_ms' => 'integer',
    ];

    public function serviceCheck(): BelongsTo
    {
        return $this->belongsTo(ServiceCheck::class);
    }
}
