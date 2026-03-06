<?php

namespace App\Livewire\Monitor;

use App\Models\ServiceCheck;
use Livewire\Attributes\Computed;
use Livewire\Component;

class UptimeBars extends Component
{
    public int $checkId;

    // 'minutes15' | 'minutes' | 'hourly' | 'days7' | 'days30' | 'daily'
    public string $mode = 'minutes15';

    // 'mini' (dashboard card) | 'full' (detail modal)
    public string $size = 'mini';

    public static array $modes = [
        'minutes' => ['label' => '10m',  'hint' => '20 bars × 30 sec'],
        'hourly'  => ['label' => '24h',  'hint' => '96 bars × 15 min'],
        'days7'   => ['label' => '7d',   'hint' => '28 bars × 6 hours'],
        'days30'  => ['label' => '30d',  'hint' => '60 bars × 12 hours'],
        'daily'   => ['label' => '90d',  'hint' => '90 bars × 1 day'],
    ];

    #[Computed]
    public function check(): ServiceCheck
    {
        return ServiceCheck::findOrFail($this->checkId);
    }

    #[Computed]
    public function bars(): array
    {
        return $this->check->getBars($this->mode);
    }

    #[Computed]
    public function summary(): array
    {
        $bars  = $this->bars;
        $data  = array_filter($bars, fn ($b) => $b['status'] !== 'no_data');
        $total = count($data);
        $up    = count(array_filter($data, fn ($b) => $b['status'] === 'up'));

        return [
            'uptime' => $total > 0 ? round(($up / $total) * 100, 2) : null,
            'total'  => count($bars),
            'data'   => $total,
        ];
    }

    public function switchMode(string $mode): void
    {
        if (! array_key_exists($mode, self::$modes)) {
            return;
        }

        $this->mode = $mode;
        unset($this->bars, $this->summary);
    }

    public function render(): \Illuminate\Contracts\View\View
    {
        return view('livewire.monitor.uptime-bars');
    }
}
