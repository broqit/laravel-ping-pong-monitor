@props(['result' => null])

<div class="flex items-center gap-3">
    <flux:button
        wire:click="testConnection"
        wire:loading.attr="disabled"
        wire:target="testConnection"
        size="sm"
        variant="ghost"
        icon="signal"
    >
        <span wire:loading.remove wire:target="testConnection">{{ __('Test connection') }}</span>
        <span wire:loading wire:target="testConnection">{{ __('Testing…') }}</span>
    </flux:button>

    @if($result !== null)
        <div @class([
            'flex flex-1 items-center gap-2 rounded-lg px-3 py-1.5 text-xs',
            'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/20 dark:text-emerald-400' => $result['status'] === 'up',
            'bg-yellow-50 text-yellow-700 dark:bg-yellow-900/20 dark:text-yellow-400'     => $result['status'] === 'degraded',
            'bg-red-50 text-red-700 dark:bg-red-900/20 dark:text-red-400'                 => $result['status'] === 'down',
        ])>
            @if($result['status'] === 'up')
                <flux:icon.check-circle class="size-3.5 shrink-0" />
            @elseif($result['status'] === 'degraded')
                <flux:icon.exclamation-triangle class="size-3.5 shrink-0" />
            @else
                <flux:icon.x-circle class="size-3.5 shrink-0" />
            @endif

            <span class="min-w-0 truncate">{{ $result['message'] }}</span>

            @if($result['response_time_ms'] !== null)
                <span class="ml-auto shrink-0 font-medium opacity-70">{{ $result['response_time_ms'] }}ms</span>
            @endif
        </div>
    @endif
</div>
