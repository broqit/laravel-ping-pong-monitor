<?php

namespace App\Console\Commands;

use App\Jobs\RunServiceCheckJob;
use App\Models\ServiceCheck;
use Illuminate\Console\Command;

class CheckServicesCommand extends Command
{
    protected $signature = 'monitor:check
                            {--id= : Check specific service check ID only}
                            {--sync : Run checks synchronously without queueing}';

    protected $description = 'Run health checks for all enabled services';

    public function handle(): int
    {
        $query = ServiceCheck::query()
            ->where('is_enabled', true)
            ->with(['service', 'environment']);

        if ($this->option('id')) {
            $query->where('id', $this->option('id'));
        }

        $checks = $query->get();

        if ($checks->isEmpty()) {
            $this->info('No enabled checks found.');

            return self::SUCCESS;
        }

        $this->info("Dispatching {$checks->count()} checks...");

        foreach ($checks as $check) {
            if ($this->option('sync')) {
                $job = new RunServiceCheckJob($check->id);
                app(\App\Services\Monitor\MonitorService::class)->runCheck($check);
                $this->line(" ✓ [{$check->environment->slug}] {$check->service->name} / {$check->name}: {$check->fresh()->status}");
            } else {
                RunServiceCheckJob::dispatch($check->id);
            }
        }

        if (! $this->option('sync')) {
            $this->info("All {$checks->count()} checks dispatched to queue.");
        }

        return self::SUCCESS;
    }
}
