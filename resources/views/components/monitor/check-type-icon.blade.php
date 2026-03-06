@props(['type' => 'http'])

@php
    $icon = match($type) {
        'http', 'https' => 'globe-alt',
        'tcp'           => 'signal',
        'mysql'         => 'circle-stack',
        'redis'         => 'bolt',
        'elasticsearch' => 'magnifying-glass',
        'memcache'      => 'cpu-chip',
        'minio'         => 'archive-box',
        'meilisearch'   => 'magnifying-glass-circle',
        'sphinx'        => 'funnel',
        'rabbitmq'      => 'queue-list',
        'postgres'      => 'circle-stack',
        'smtp'          => 'envelope',
        'remp'          => 'heart',
        default         => 'server',
    };
    $color = match($type) {
        'http', 'https' => 'text-blue-500',
        'tcp'           => 'text-purple-500',
        'mysql'         => 'text-orange-500',
        'redis'         => 'text-red-500',
        'elasticsearch' => 'text-yellow-500',
        'memcache'      => 'text-indigo-500',
        'minio'         => 'text-cyan-500',
        'meilisearch'   => 'text-pink-500',
        'sphinx'        => 'text-teal-500',
        'rabbitmq'      => 'text-amber-500',
        'postgres'      => 'text-sky-600',
        'smtp'          => 'text-lime-600',
        'remp'          => 'text-rose-500',
        default         => 'text-zinc-400',
    };
@endphp

<flux:icon :name="$icon" class="size-3.5 shrink-0 {{ $color }}" />
