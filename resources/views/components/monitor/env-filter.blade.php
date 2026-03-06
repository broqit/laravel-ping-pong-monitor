@props(['environments', 'activeId' => null])

<div class="flex flex-wrap items-center gap-2">
    <flux:text class="text-sm font-medium">{{ __('Environment:') }}</flux:text>

    <flux:button
        wire:click="filterByEnvironment(null)"
        size="sm"
        variant="{{ $activeId === null ? 'filled' : 'ghost' }}"
    >{{ __('All') }}</flux:button>

    @foreach($environments as $env)
        <flux:button
            wire:click="filterByEnvironment({{ $env->id }})"
            size="sm"
            variant="{{ $activeId === $env->id ? 'filled' : 'ghost' }}"
        >
            <span class="inline-block size-2 rounded-full mr-1" style="background-color: {{ $env->color }}"></span>
            {{ $env->name }}
        </flux:button>
    @endforeach
</div>
