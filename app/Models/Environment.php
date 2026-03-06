<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Environment extends Model
{
    protected $fillable = ['name', 'slug', 'color', 'sort_order'];

    public function serviceChecks(): HasMany
    {
        return $this->hasMany(ServiceCheck::class);
    }
}
