@extends('layouts.public', ['title' => 'Ping-Pong Monitor'])

@section('content')
<div class="space-y-6">
    <section class="relative overflow-hidden rounded-2xl border border-zinc-200 bg-white p-6 dark:border-zinc-700 dark:bg-zinc-900">
        <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(circle_at_top_right,_rgba(16,185,129,0.13),_transparent_45%),radial-gradient(circle_at_bottom_left,_rgba(59,130,246,0.10),_transparent_40%)]"></div>
        <div class="relative">
            <flux:badge color="green" size="sm" icon="signal">{{ __('Service monitoring') }}</flux:badge>
            <flux:heading size="xl" class="mt-4">{{ __('Know when your services go down.') }}</flux:heading>
            <flux:text class="mt-2 max-w-3xl text-zinc-600 dark:text-zinc-300">
                {{ __('Internal uptime monitor for dev, stage and prod with incidents timeline, on-demand reruns and multi-channel alerts. Supports HTTP, TCP, DB/search/broker checks and REMP health endpoints.') }}
            </flux:text>

            <div class="mt-4 flex flex-wrap gap-2">
                <flux:badge color="green" size="sm" icon="check-circle">82 {{ __('up') }}</flux:badge>
                <flux:badge color="yellow" size="sm" icon="exclamation-triangle">3 {{ __('degraded') }}</flux:badge>
                <flux:badge color="red" size="sm" icon="x-circle">1 {{ __('down') }}</flux:badge>
                <flux:badge color="zinc" size="sm" icon="clock">30s polling</flux:badge>
            </div>

            <div class="mt-6 flex flex-wrap gap-2">
                <flux:button variant="ghost" :href="route('incidents.public')" icon="exclamation-circle">{{ __('Public incidents') }}</flux:button>
                @auth
                    <flux:button variant="filled" :href="route('dashboard')" icon="layout-grid">{{ __('Open Dashboard') }}</flux:button>
                @else
                    @if(Route::has('login'))
                        <flux:button variant="filled" :href="route('login')" icon="arrow-right-end-on-rectangle">{{ __('Sign in') }}</flux:button>
                    @endif
                @endauth
            </div>
        </div>
    </section>

    <section class="rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
        <div class="mb-4 flex items-center justify-between">
            <div>
                <flux:heading size="sm">{{ __('Live Preview') }}</flux:heading>
                <flux:text class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('Example status cards similar to dashboard sections') }}</flux:text>
            </div>
            <flux:badge color="zinc" size="sm">{{ __('Production') }}</flux:badge>
        </div>

        <div class="grid gap-3 md:grid-cols-2 xl:grid-cols-3">
            @php
                $previewChecks = [
                    ['group' => 'REMP2020', 'service' => 'Beam',     'check' => 'Health (overall)', 'status' => 'up',       'latency' => '112ms', 'bars' => [1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1]],
                    ['group' => 'REMP2020', 'service' => 'Campaign', 'check' => 'Health (storage)', 'status' => 'down',     'latency' => '488ms', 'bars' => [1,1,1,1,1,1,1,1,1,1,1,1,1,1,0,0,0,0,0,0]],
                    ['group' => 'Infra',    'service' => 'Mail Relay','check' => 'SMTP STARTTLS',   'status' => 'up',       'latency' => '37ms',  'bars' => [1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1]],
                    ['group' => 'Legacy',   'service' => 'Redis',    'check' => 'Redis Primary',    'status' => 'degraded', 'latency' => '1208ms','bars' => [1,1,1,1,1,1,1,1,1,1,1,1,1,2,2,2,1,1,1,1]],
                    ['group' => 'New CMS',  'service' => 'API',      'check' => 'HTTP Health',      'status' => 'up',       'latency' => '90ms',  'bars' => [1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1]],
                    ['group' => 'REMP2020', 'service' => 'SSO',      'check' => 'Health (redis)',   'status' => 'up',       'latency' => '75ms',  'bars' => [1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1,1]],
                ];
            @endphp

            @foreach($previewChecks as $row)
                <div class="rounded-xl border border-zinc-200 bg-zinc-50 p-3 dark:border-zinc-700 dark:bg-zinc-800/60">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <flux:text class="text-[11px] text-zinc-500 dark:text-zinc-400">{{ $row['group'] }} · {{ $row['service'] }}</flux:text>
                            <flux:text class="text-sm font-semibold">{{ $row['check'] }}</flux:text>
                        </div>
                        @if($row['status'] === 'up')
                            <flux:badge color="green" size="sm">{{ __('up') }}</flux:badge>
                        @elseif($row['status'] === 'degraded')
                            <flux:badge color="yellow" size="sm">{{ __('degraded') }}</flux:badge>
                        @else
                            <flux:badge color="red" size="sm">{{ __('down') }}</flux:badge>
                        @endif
                    </div>

                    <div class="mt-2 text-xs text-zinc-500 dark:text-zinc-400">{{ $row['latency'] }}</div>

                    <div class="mt-2 flex h-[10px] gap-px">
                        @foreach($row['bars'] as $bar)
                            <span
                                @class([
                                    'flex-1 rounded-[1px]',
                                    'bg-emerald-500/85' => $bar === 1,
                                    'bg-amber-400/90' => $bar === 2,
                                    'bg-rose-500/90' => $bar === 0,
                                    'bg-zinc-300 dark:bg-zinc-700' => $bar === null,
                                ])
                            ></span>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    <section class="grid gap-4 md:grid-cols-2">
        <div class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:heading size="sm">{{ __('Core Capabilities') }}</flux:heading>
            <div class="mt-3 flex flex-wrap gap-2">
                @foreach([
                    __('Environment filter'),
                    __('Incidents feed'),
                    __('Section rerun'),
                    __('All checks rerun'),
                    __('Per-check detail'),
                    __('Queue jobs'),
                ] as $item)
                    <flux:badge color="zinc" size="sm">{{ $item }}</flux:badge>
                @endforeach
            </div>
        </div>
        <div class="rounded-xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:heading size="sm">{{ __('Checker Types') }}</flux:heading>
            <div class="mt-3 flex flex-wrap gap-2">
                @foreach(['HTTP / HTTPS', 'TCP', 'MySQL', 'PostgreSQL', 'Redis', 'Elasticsearch', 'Memcache', 'MinIO', 'Meilisearch', 'Sphinx', 'RabbitMQ', 'SMTP / TLS', 'REMP Health'] as $t)
                    <flux:badge color="zinc" size="sm">{{ $t }}</flux:badge>
                @endforeach
            </div>
        </div>
    </section>
</div>
@endsection
