<?php

namespace App\Livewire;

use App\Jobs\DispatchServiceChecksJob;
use App\Models\Environment;
use App\Models\Incident;
use App\Models\ServiceCheck;
use App\Models\ServiceGroup;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

class Dashboard extends Component
{
    public ?int $environmentId = null;

    public bool $showDetail = false;

    public ?int $selectedCheckId = null;

    public ?string $actionMessage = null;

    #[Computed]
    public function environments(): \Illuminate\Database\Eloquent\Collection
    {
        return Environment::orderBy('sort_order')->orderBy('name')->get();
    }

    #[Computed]
    public function groups(): \Illuminate\Database\Eloquent\Collection
    {
        return ServiceGroup::with([
            'services' => fn ($q) => $q->where('is_active', true),
            'services.checks' => fn ($q) => $q
                ->where('is_enabled', true)
                ->when($this->environmentId, fn ($q) => $q->where('environment_id', $this->environmentId))
                ->with('environment'),
        ])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->filter(fn ($group) => $group->services->isNotEmpty());
    }

    #[Computed]
    public function stats(): array
    {
        $query = \App\Models\ServiceCheck::query()
            ->where('is_enabled', true)
            ->when($this->environmentId, fn ($q) => $q->where('environment_id', $this->environmentId));

        $all = $query->get();

        return [
            'total' => $all->count(),
            'up' => $all->where('status', 'up')->count(),
            'down' => $all->where('status', 'down')->count(),
            'degraded' => $all->where('status', 'degraded')->count(),
            'unknown' => $all->where('status', 'unknown')->count(),
        ];
    }

    #[Computed]
    public function recentIncidents(): \Illuminate\Database\Eloquent\Collection
    {
        return Incident::with(['serviceCheck.service', 'serviceCheck.environment'])
            ->orderByDesc('started_at')
            ->limit(20)
            ->get()
            ->groupBy(fn ($i) => $i->started_at->toDateString());
    }

    public function filterByEnvironment(?int $id): void
    {
        $this->environmentId = $id;
        unset($this->environments, $this->groups, $this->stats, $this->recentIncidents);
    }

    public function openDetail(int $checkId): void
    {
        $this->selectedCheckId = $checkId;
        $this->showDetail = true;
    }

    #[On('close-detail')]
    public function closeDetail(): void
    {
        $this->showDetail = false;
        $this->selectedCheckId = null;
    }

    public function rerunAllChecks(): void
    {
        $count = $this->enabledChecksQuery()->count();

        if ($count === 0) {
            $this->actionMessage = 'No enabled checks to queue.';

            return;
        }

        DispatchServiceChecksJob::dispatch(
            serviceGroupId: null,
            environmentId: $this->environmentId
        );

        $this->actionMessage = "Queued {$count} checks.";
    }

    public function rerunGroupChecks(int $groupId): void
    {
        $group = ServiceGroup::findOrFail($groupId);
        $count = $this->enabledChecksQuery($groupId)->count();

        if ($count === 0) {
            $this->actionMessage = "No enabled checks in {$group->name}.";

            return;
        }

        DispatchServiceChecksJob::dispatch(
            serviceGroupId: $groupId,
            environmentId: $this->environmentId
        );

        $this->actionMessage = "Queued {$count} checks for {$group->name}.";
    }

    #[On('check-completed')]
    public function refreshData(): void
    {
        unset($this->groups, $this->stats, $this->recentIncidents);
    }

    private function enabledChecksQuery(?int $groupId = null): Builder
    {
        return ServiceCheck::query()
            ->where('is_enabled', true)
            ->when($this->environmentId, fn (Builder $q) => $q->where('environment_id', $this->environmentId))
            ->when($groupId, function (Builder $q, int $groupId) {
                $q->whereHas('service', fn (Builder $service) => $service->where('service_group_id', $groupId));
            });
    }

    public function render(): \Illuminate\Contracts\View\View
    {
        return view('livewire.dashboard');
    }
}
