<?php

namespace App\Jobs;

use App\Models\ServiceCheck;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Queue\Queueable;

class DispatchServiceChecksJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 120;

    public function __construct(
        public readonly ?int $serviceGroupId = null,
        public readonly ?int $environmentId = null,
    ) {}

    public function handle(): void
    {
        $this->checksQuery()
            ->select('id')
            ->orderBy('id')
            ->chunkById(100, function ($checks): void {
                foreach ($checks as $check) {
                    RunServiceCheckJob::dispatch($check->id);
                }
            });
    }

    private function checksQuery(): Builder
    {
        return ServiceCheck::query()
            ->where('is_enabled', true)
            ->when($this->environmentId, fn (Builder $q) => $q->where('environment_id', $this->environmentId))
            ->when($this->serviceGroupId, function (Builder $q, int $groupId): void {
                $q->whereHas('service', fn (Builder $service) => $service->where('service_group_id', $groupId));
            });
    }
}
