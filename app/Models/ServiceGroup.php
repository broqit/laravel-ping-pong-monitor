<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class ServiceGroup extends Model
{
    protected $fillable = ['name', 'slug', 'description', 'icon', 'sort_order'];

    public function services(): HasMany
    {
        return $this->hasMany(Service::class)->orderBy('sort_order')->orderBy('name');
    }

    public function serviceChecks(): HasManyThrough
    {
        return $this->hasManyThrough(ServiceCheck::class, Service::class);
    }

    public function getOverallStatusAttribute(): string
    {
        $statuses = $this->serviceChecks()->pluck('status');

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
