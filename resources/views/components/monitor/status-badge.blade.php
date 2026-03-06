@props(['status' => 'unknown'])

@php
    $config = match($status) {
        'up'       => ['label' => 'Online',   'color' => 'green', 'icon' => 'check-circle'],
        'down'     => ['label' => 'Down',     'color' => 'red',   'icon' => 'x-circle'],
        'degraded' => ['label' => 'Degraded', 'color' => 'yellow','icon' => 'exclamation-triangle'],
        default    => ['label' => 'Unknown',  'color' => 'zinc',  'icon' => 'question-mark-circle'],
    };
@endphp

<flux:badge size="sm" :color="$config['color']" :icon="$config['icon']">
    {{ $config['label'] }}
</flux:badge>
