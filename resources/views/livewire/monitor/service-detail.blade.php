<div class="fixed inset-x-4 top-8 z-50 mx-auto max-w-2xl overflow-hidden rounded-2xl border border-zinc-200 bg-white shadow-2xl dark:border-zinc-700 dark:bg-zinc-900 sm:inset-x-auto sm:left-1/2 sm:-translate-x-1/2">
    {{-- Header --}}
    <div class="flex items-start justify-between border-b border-zinc-100 px-5 py-4 dark:border-zinc-700">
        <div>
            <div class="flex items-center gap-2">
                <x-monitor.check-type-icon :type="$this->check->type" />
                <flux:heading size="lg">{{ $this->check->name }}</flux:heading>
                <x-monitor.status-badge :status="$this->check->status" />
            </div>
            <div class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-zinc-400">
                <span>{{ $this->check->service->serviceGroup->name }}</span>
                <span>›</span>
                <span>{{ $this->check->service->name }}</span>
                <span class="inline-flex items-center gap-1">
                    <span class="inline-block size-1.5 rounded-full" style="background-color: {{ $this->check->environment->color }}"></span>
                    {{ $this->check->environment->name }}
                </span>
                <span>{{ $this->check->typeLabel() }}</span>
                <span>{{ $this->check->host }}@if($this->check->port):{{ $this->check->port }}@endif</span>
            </div>
        </div>
        <div class="flex items-center gap-2">
            <flux:button wire:click="runCheck" size="sm" variant="ghost" icon="arrow-path">{{ __('Check now') }}</flux:button>
            <flux:button wire:click="$dispatch('close-detail')" size="sm" variant="ghost" icon="x-mark" />
        </div>
    </div>

    <div class="max-h-[70vh] overflow-y-auto">
        {{-- Stats row --}}
        <div class="grid grid-cols-3 divide-x divide-zinc-100 border-b border-zinc-100 dark:divide-zinc-700 dark:border-zinc-700">
            <div class="px-4 py-3 text-center">
                <div class="text-xs text-zinc-400">{{ __('Response time') }}</div>
                <div class="mt-0.5 text-lg font-semibold">
                    @if($this->check->last_response_time_ms !== null)
                        {{ $this->check->last_response_time_ms }}<span class="text-sm font-normal text-zinc-400">ms</span>
                    @else
                        <span class="text-zinc-300">—</span>
                    @endif
                </div>
            </div>
            <div class="px-4 py-3 text-center">
                <div class="text-xs text-zinc-400">{{ __('Uptime 7d') }}</div>
                <div class="mt-0.5 text-lg font-semibold {{ $this->check->uptimePercent(7) >= 99 ? 'text-emerald-600' : ($this->check->uptimePercent(7) >= 80 ? 'text-yellow-500' : 'text-red-500') }}">
                    {{ $this->check->uptimePercent(7) }}<span class="text-sm font-normal">%</span>
                </div>
            </div>
            <div class="px-4 py-3 text-center">
                <div class="text-xs text-zinc-400">{{ __('Last checked') }}</div>
                <div class="mt-0.5 text-sm font-medium">
                    @if($this->check->last_checked_at)
                        {{ $this->check->last_checked_at->diffForHumans() }}
                    @else
                        <span class="text-zinc-300">{{ __('Never') }}</span>
                    @endif
                </div>
            </div>
        </div>

        {{-- Active Incident --}}
        @if($this->check->activeIncident)
            <div class="mx-4 mt-4 flex items-center gap-3 rounded-lg border border-red-200 bg-red-50 px-3 py-2.5 dark:border-red-900 dark:bg-red-900/20">
                <flux:icon.exclamation-circle class="size-5 shrink-0 text-red-500" />
                <div>
                    <div class="text-sm font-medium text-red-700 dark:text-red-400">{{ __('Active Incident') }}</div>
                    <div class="text-xs text-red-500">{{ __('Started :time', ['time' => $this->check->activeIncident->started_at->diffForHumans()]) }}</div>
                </div>
            </div>
        @endif

        {{-- Uptime bars --}}
        <div class="px-5 py-4">
            <livewire:monitor.uptime-bars
                :check-id="$this->check->id"
                mode="daily"
                size="full"
                :key="'detail-bars-'.$this->check->id"
            />
        </div>

        {{-- Recent Results --}}
        <div class="px-5 pb-4">
            <flux:text class="mb-2 text-xs font-medium">{{ __('Recent checks (last 50)') }}</flux:text>
            <div class="space-y-1">
                @forelse($this->recentResults as $result)
                    <div class="flex items-center gap-3 rounded-md px-2 py-1.5 text-xs {{ $result->status === 'up' ? 'bg-emerald-50 dark:bg-emerald-900/10' : ($result->status === 'degraded' ? 'bg-yellow-50 dark:bg-yellow-900/10' : 'bg-red-50 dark:bg-red-900/10') }}">
                        <x-monitor.status-dot :status="$result->status" />
                        <span class="w-28 shrink-0 text-zinc-400">{{ $result->checked_at->format('M j, H:i:s') }}</span>
                        @if($result->response_time_ms !== null)
                            <span class="w-16 shrink-0 text-zinc-500">{{ $result->response_time_ms }}ms</span>
                        @endif
                        <span class="truncate text-zinc-500">{{ $result->message }}</span>
                    </div>
                @empty
                    <flux:text class="text-xs text-zinc-400">{{ __('No results yet') }}</flux:text>
                @endforelse
            </div>
        </div>

        {{-- Incidents --}}
        @if($this->incidents->isNotEmpty())
            <div class="border-t border-zinc-100 px-5 py-4 dark:border-zinc-700">
                <flux:text class="mb-2 text-xs font-medium">{{ __('Incident history') }}</flux:text>
                <div class="space-y-1">
                    @foreach($this->incidents as $incident)
                        <div class="flex items-center gap-3 rounded-md border border-zinc-100 px-2 py-1.5 text-xs dark:border-zinc-700">
                            @if($incident->isResolved())
                                <flux:icon.check-circle class="size-3.5 text-emerald-500" />
                            @else
                                <flux:icon.exclamation-circle class="size-3.5 text-red-500" />
                            @endif
                            <span class="text-zinc-500">{{ $incident->started_at->format('M j, H:i') }}</span>
                            @if($incident->isResolved())
                                <span class="text-zinc-400">→ {{ $incident->resolved_at->format('H:i') }}</span>
                                <span class="text-zinc-400">{{ $incident->durationForHumans() }}</span>
                            @else
                                <span class="text-red-500 font-medium">{{ __('Ongoing') }}</span>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</div>
