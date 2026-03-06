<div wire:poll.30s="refreshData" class="flex flex-col gap-6">

    <x-monitor.dashboard-header :stats="$this->stats" />

    <x-monitor.env-filter :environments="$this->environments" :active-id="$environmentId" />

    @if($actionMessage)
        <div class="rounded-lg border border-blue-200 bg-blue-50 px-3 py-2 text-sm text-blue-700 dark:border-blue-900 dark:bg-blue-900/20 dark:text-blue-300">
            {{ $actionMessage }}
        </div>
    @endif

    {{-- Service Groups --}}
    @forelse($this->groups as $group)
        <x-monitor.service-group :group="$group" />
    @empty
        <div class="flex flex-col items-center justify-center rounded-xl border border-dashed border-zinc-300 py-16 dark:border-zinc-700">
            <flux:icon.server class="size-12 text-zinc-300" />
            <flux:heading class="mt-3">{{ __('No services configured yet.') }}</flux:heading>
            <flux:text>{{ __('No services in this environment.') }}</flux:text>
            <flux:button class="mt-4" href="{{ route('monitor.services') }}" wire:navigate>
                {{ __('Configure Services') }}
            </flux:button>
        </div>
    @endforelse

    {{-- Recent Incidents --}}
    @if($this->recentIncidents->isNotEmpty())
        <x-monitor.incidents :incidents="$this->recentIncidents" />
    @endif

    {{-- Service Detail Modal --}}
    @if($showDetail && $selectedCheckId)
        <livewire:monitor.service-detail :check-id="$selectedCheckId" />
        <div
            wire:click="closeDetail"
            class="fixed inset-0 z-40 bg-black/50 backdrop-blur-sm"
        ></div>
    @endif

</div>
