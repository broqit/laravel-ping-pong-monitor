<?php

namespace App\Livewire\Monitor;

use App\Jobs\RunServiceCheckJob;
use App\Models\ServiceCheck;
use Livewire\Attributes\Computed;
use Livewire\Component;

class ServiceDetail extends Component
{
    public int $checkId;

    #[Computed]
    public function check(): ServiceCheck
    {
        return ServiceCheck::with(['service.serviceGroup', 'environment', 'activeIncident'])
            ->findOrFail($this->checkId);
    }

    #[Computed]
    public function recentResults(): \Illuminate\Database\Eloquent\Collection
    {
        return $this->check->results()->limit(50)->get();
    }

    #[Computed]
    public function incidents(): \Illuminate\Database\Eloquent\Collection
    {
        return $this->check->incidents()->with('serviceCheck')->limit(10)->get();
    }

    public function runCheck(): void
    {
        RunServiceCheckJob::dispatchSync($this->checkId);
        unset($this->check, $this->recentResults, $this->incidents);
        $this->dispatch('check-completed');
    }

    public function render(): \Illuminate\Contracts\View\View
    {
        return view('livewire.monitor.service-detail');
    }
}
