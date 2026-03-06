<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ServiceCheck extends Model
{
    protected $fillable = [
        'service_id', 'environment_id', 'type', 'name', 'host', 'port',
        'config', 'is_enabled', 'status', 'last_checked_at', 'last_response_time_ms', 'consecutive_failures',
    ];

    protected $casts = [
        'config' => 'array',
        'is_enabled' => 'boolean',
        'last_checked_at' => 'datetime',
        'port' => 'integer',
        'last_response_time_ms' => 'integer',
        'consecutive_failures' => 'integer',
    ];

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function environment(): BelongsTo
    {
        return $this->belongsTo(Environment::class);
    }

    public function results(): HasMany
    {
        return $this->hasMany(CheckResult::class)->orderByDesc('checked_at');
    }

    public function incidents(): HasMany
    {
        return $this->hasMany(Incident::class)->orderByDesc('started_at');
    }

    public function activeIncident(): HasOne
    {
        return $this->hasOne(Incident::class)->whereNull('resolved_at')->latest('started_at');
    }

    public function isUp(): bool
    {
        return $this->status === 'up';
    }

    public function isDown(): bool
    {
        return $this->status === 'down';
    }

    public function isDegraded(): bool
    {
        return $this->status === 'degraded';
    }

    public function uptimePercent(int $days = 7): float
    {
        $since = now()->subDays($days);
        $total = $this->results()->where('checked_at', '>=', $since)->count();

        if ($total === 0) {
            return 100.0;
        }

        $up = $this->results()->where('checked_at', '>=', $since)->where('status', 'up')->count();

        return round(($up / $total) * 100, 2);
    }

    /**
     * Returns last $hours bars (one bar = one hour).
     * Each bar: ['hour' => Carbon, 'status' => up|down|degraded|no_data, 'uptime' => float|null]
     */
    /**
     * Universal bar builder. Modes:
     *   'hourly'  — 24 bars × 1h each (last 24h)
     *   'daily'   — 90 bars × 1d each (last 90 days)
     *   'weekly'  — 12 bars × 7d each (last 12 weeks)
     *   'monthly' — 12 bars × 30d each (last 12 months)
     *   'minutes' — 6 bars × 10min each (current hour only)
     *
     * Each bar: ['label' => string, 'from' => Carbon, 'status' => up|down|degraded|no_data, 'uptime' => float|null]
     */
    /**
     * Modes and their resolution:
     *   minutes15 — 96 bars × 15 min  (last 24h) — used in mini/dashboard cards
     *   minutes   — 20 bars × 30 sec  (last 10 min)
     *   hourly    — 96 bars × 15 min  (last 24h)
     *   days7     — 28 bars × 6 h     (last 7 days)
     *   days30    — 60 bars × 12 h    (last 30 days)
     *   daily     — 90 bars × 1 day   (last 90 days)
     */
    public function getBars(string $mode = 'hourly'): array
    {
        [$slots, $stepMinutes, $since, $labelFn] = $this->barConfig($mode);

        $results = $this->results()
            ->select(['status', 'checked_at'])
            ->where('checked_at', '>=', $since)
            ->get();

        // Group by slot: floor timestamp to stepMinutes boundary
        $grouped = $results->groupBy(function ($r) use ($stepMinutes) {
            $ts   = $r->checked_at->timestamp;
            $step = $stepMinutes * 60;

            return (int) floor($ts / $step) * $step;
        });

        $bars = [];
        for ($i = $slots - 1; $i >= 0; $i--) {
            $ts    = now()->timestamp;
            $step  = $stepMinutes * 60;
            // slot start for offset $i: current slot minus $i steps
            $slotTs = (int) floor($ts / $step) * $step - ($i * $step);
            $from   = \Carbon\Carbon::createFromTimestamp($slotTs);
            $group  = $grouped[$slotTs] ?? null;

            if (! $group || $group->isEmpty()) {
                $bars[] = ['label' => $labelFn($from), 'from' => $from, 'status' => 'no_data', 'uptime' => null];
                continue;
            }

            $total = $group->count();
            $up    = $group->where('status', 'up')->count();
            $pct   = round(($up / $total) * 100, 1);

            $bars[] = [
                'label'  => $labelFn($from),
                'from'   => $from,
                'status' => match (true) {
                    $pct >= 99 => 'up',
                    $pct >= 50 => 'degraded',
                    default    => 'down',
                },
                'uptime' => $pct,
            ];
        }

        return $bars;
    }

    /**
     * Returns [slots, stepMinutes, since, labelFn]
     */
    private function barConfig(string $mode): array
    {
        return match ($mode) {
            // 10 хв → бари по 30 сек (20 барів)
            'minutes' => [
                20,
                0.5,
                now()->subMinutes(10),
                fn ($d) => $d->format('H:i:s'),
            ],
            // 24h (mini) → бари по 15 хв (96 барів)
            'minutes15',
            // 24h (full) → бари по 15 хв (96 барів)
            'hourly' => [
                96,
                15,
                now()->subHours(24),
                fn ($d) => $d->format('H:i'),
            ],
            // 7 днів → бари по 6 год (28 барів)
            'days7' => [
                28,
                360,
                now()->subDays(7),
                fn ($d) => $d->format('D H:i'),
            ],
            // 30 днів → бари по 12 год (60 барів)
            'days30' => [
                60,
                720,
                now()->subDays(30),
                fn ($d) => $d->format('M j H:i'),
            ],
            // 90 днів → бари по 1 день (90 барів)
            'daily' => [
                90,
                1440,
                now()->subDays(90),
                fn ($d) => $d->format('M j'),
            ],
            default => $this->barConfig('hourly'),
        };
    }

    public function statusBadgeColor(): string
    {
        return match ($this->status) {
            'up' => 'green',
            'down' => 'red',
            'degraded' => 'yellow',
            default => 'zinc',
        };
    }

    public function typeLabel(): string
    {
        return match ($this->type) {
            'http'          => 'HTTP',
            'tcp'           => 'TCP',
            'mysql'         => 'MySQL',
            'redis'         => 'Redis',
            'elasticsearch' => 'Elasticsearch',
            'memcache'      => 'Memcache',
            'minio'         => 'MinIO',
            'meilisearch'   => 'Meilisearch',
            'sphinx'        => 'Sphinx',
            'rabbitmq'      => 'RabbitMQ',
            'postgres'      => 'PostgreSQL',
            'smtp'          => 'SMTP',
            default         => strtoupper($this->type),
        };
    }

    public function typeIcon(): string
    {
        return match ($this->type) {
            'http'          => 'globe-alt',
            'tcp'           => 'signal',
            'mysql'         => 'circle-stack',
            'redis'         => 'bolt',
            'elasticsearch' => 'magnifying-glass',
            'memcache'      => 'cpu-chip',
            'minio'         => 'archive-box',
            'meilisearch'   => 'magnifying-glass-circle',
            'sphinx'        => 'funnel',
            'rabbitmq'      => 'queue-list',
            'postgres'      => 'circle-stack',
            'smtp'          => 'envelope',
            default         => 'server',
        };
    }
}
