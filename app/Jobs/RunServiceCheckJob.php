<?php

namespace App\Jobs;

use App\Models\ServiceCheck;
use App\Services\Monitor\MonitorService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class RunServiceCheckJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 30;

    public function __construct(
        public readonly int $serviceCheckId,
    ) {}

    public function handle(MonitorService $monitor): void
    {
        $check = ServiceCheck::find($this->serviceCheckId);

        if (! $check || ! $check->is_enabled) {
            return;
        }

        $monitor->runCheck($check);
    }
}
