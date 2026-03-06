@props(['stats'])

<div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
    <div>
        <flux:heading size="xl">{{ __('Service Monitor') }}</flux:heading>
        <flux:text class="mt-1">
            @if($stats['down'] > 0 || $stats['degraded'] > 0)
                <span class="flex items-center gap-1.5 text-red-600 dark:text-red-400">
                    <flux:icon.exclamation-circle class="size-4" />
                    {{ __(':down down, :degraded degraded', ['down' => $stats['down'], 'degraded' => $stats['degraded']]) }}
                </span>
            @else
                <span class="flex items-center gap-1.5 text-emerald-600 dark:text-emerald-400">
                    <flux:icon.check-circle class="size-4" />
                    {{ __('All :up services operational', ['up' => $stats['up']]) }}
                </span>
            @endif
        </flux:text>
    </div>

    <div class="flex flex-wrap items-center gap-2">
        <flux:button
            wire:click="rerunAllChecks"
            wire:loading.attr="disabled"
            wire:target="rerunAllChecks"
            size="sm"
            variant="filled"
            icon="arrow-path"
        >
            <span wire:loading.remove wire:target="rerunAllChecks">{{ __('Run all checks') }}</span>
            <span wire:loading wire:target="rerunAllChecks">{{ __('Queueing…') }}</span>
        </flux:button>

        @if($stats['up'] > 0)
            <flux:badge color="green" size="lg" icon="check-circle">{{ $stats['up'] }} {{ __('up') }}</flux:badge>
        @endif
        @if($stats['degraded'] > 0)
            <flux:badge color="yellow" size="lg" icon="exclamation-triangle">{{ $stats['degraded'] }} {{ __('degraded') }}</flux:badge>
        @endif
        @if($stats['down'] > 0)
            <flux:badge color="red" size="lg" icon="x-circle">{{ $stats['down'] }} {{ __('down') }}</flux:badge>
        @endif
        @if($stats['unknown'] > 0)
            <flux:badge color="zinc" size="lg" icon="question-mark-circle">{{ $stats['unknown'] }} {{ __('unknown') }}</flux:badge>
        @endif
    </div>
</div>
