@props(['status' => 'unknown'])

@php
    $classes = match($status) {
        'up'       => 'bg-emerald-500',
        'down'     => 'bg-red-500 animate-pulse',
        'degraded' => 'bg-yellow-400 animate-pulse',
        default    => 'bg-zinc-300 dark:bg-zinc-600',
    };
@endphp

<span class="inline-block size-2.5 shrink-0 rounded-full {{ $classes }}"></span>
