<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Service extends Model
{
    protected $fillable = ['service_group_id', 'name', 'description', 'sort_order', 'is_active'];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function serviceGroup(): BelongsTo
    {
        return $this->belongsTo(ServiceGroup::class);
    }

    public function checks(): HasMany
    {
        return $this->hasMany(ServiceCheck::class)->orderBy('environment_id')->orderBy('name');
    }

    public function getOverallStatusAttribute(): string
    {
        $statuses = $this->checks()->pluck('status');

        if ($statuses->contains('down')) {
            return 'down';
        }
        if ($statuses->contains('degraded')) {
            return 'degraded';
        }
        if ($statuses->contains('unknown')) {
            return 'unknown';
        }

        return 'up';
    }
}
