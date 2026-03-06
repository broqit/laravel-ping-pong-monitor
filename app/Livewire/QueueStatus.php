<?php

namespace App\Livewire;

use App\Jobs\RunServiceCheckJob;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;
use Livewire\Component;

class QueueStatus extends Component
{
    #[Computed]
    public function stats(): array
    {
        $connection = config('queue.default');

        if ($connection !== 'database') {
            return [
                'driver'       => $connection,
                'pending'      => null,
                'failed'       => 0,
                'worker_alive' => null,
            ];
        }

        $pending = DB::table('jobs')->count();
        $failed  = DB::table('failed_jobs')->count();

        $workerAlive = true;
        if ($pending > 0) {
            $oldestAvailableAt = DB::table('jobs')
                ->where('available_at', '<=', now()->timestamp)
                ->min('available_at');

            $waitSeconds = $oldestAvailableAt
                ? now()->timestamp - $oldestAvailableAt
                : 0;

            $workerAlive = $waitSeconds < 90;
        }

        return [
            'driver'       => $connection,
            'pending'      => $pending,
            'failed'       => $failed,
            'worker_alive' => $workerAlive,
        ];
    }

    public function runChecks(): void
    {
        $checks = \App\Models\ServiceCheck::where('is_enabled', true)->get();

        foreach ($checks as $check) {
            RunServiceCheckJob::dispatch($check->id);
        }

        unset($this->stats);
        $this->dispatch('checks-dispatched');
        $this->dispatch('$refresh');
    }

    public function render(): \Illuminate\Contracts\View\View
    {
        return view('livewire.queue-status');
    }
}
