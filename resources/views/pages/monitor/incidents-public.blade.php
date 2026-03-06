@extends('layouts.public', ['title' => __('Recent Incidents — Public'), 'wide' => true])

@section('content')
<div class="space-y-4">
    <section class="rounded-2xl border border-zinc-200 bg-white p-5 dark:border-zinc-700 dark:bg-zinc-900">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <flux:heading size="lg">{{ __('Recent Incidents') }}</flux:heading>
                <flux:text class="mt-1 text-zinc-500 dark:text-zinc-400">
                    {{ __('Public page · Last :days day(s) · Updated :time', ['days' => $days, 'time' => now()->format('Y-m-d H:i')]) }}
                </flux:text>
            </div>
            <div class="flex flex-wrap gap-2">
                @foreach([1, 3, 7, 14, 30] as $d)
                    <flux:button
                        size="xs"
                        :variant="$days === $d ? 'filled' : 'ghost'"
                        :href="route('incidents.public', ['days' => $d, 'environment' => $environment])"
                    >{{ $d }}d</flux:button>
                @endforeach
            </div>
        </div>
    </section>

    <section class="rounded-2xl border border-zinc-200 bg-white p-4 dark:border-zinc-700 dark:bg-zinc-900">
        <div class="flex flex-wrap items-center gap-2">
            <flux:text class="text-xs font-medium text-zinc-500 dark:text-zinc-400">{{ __('Environment:') }}</flux:text>
            <flux:button size="xs" :variant="$environment === null ? 'filled' : 'ghost'" :href="route('incidents.public', ['days' => $days])">{{ __('All') }}</flux:button>
            @foreach($environments as $env)
                <flux:button
                    size="xs"
                    :variant="$environment === $env->slug ? 'filled' : 'ghost'"
                    :href="route('incidents.public', ['days' => $days, 'environment' => $env->slug])"
                >
                    {{ $env->name }}
                </flux:button>
            @endforeach
        </div>
    </section>

    @php
        $groups = $environment === null
            ? $incidents->groupBy(fn ($incident) => $incident->serviceCheck->environment->name ?? 'Unknown')
            : collect([(optional($incidents->first()?->serviceCheck?->environment)->name ?? strtoupper((string) $environment)) => $incidents]);
    @endphp

    @if($incidents->isEmpty())
        <section class="overflow-hidden rounded-2xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
            <div class="p-8 text-center">
                <flux:icon.clock class="mx-auto size-10 text-zinc-300" />
                <flux:text class="mt-3 text-zinc-500 dark:text-zinc-400">{{ __('No incidents for selected period/filter.') }}</flux:text>
            </div>
        </section>
    @else
        @foreach($groups as $groupName => $groupIncidents)
            <section class="overflow-hidden rounded-2xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
                <div class="border-b border-zinc-100 px-4 py-3 dark:border-zinc-700">
                    <flux:heading size="sm">{{ $groupName }}</flux:heading>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm">
                        <thead class="bg-zinc-50 text-zinc-500 dark:bg-zinc-800 dark:text-zinc-300">
                        <tr>
                            <th class="px-4 py-3 text-left font-medium">{{ __('Status') }}</th>
                            <th class="px-4 py-3 text-left font-medium">{{ __('Service') }}</th>
                            <th class="px-4 py-3 text-left font-medium">{{ __('Started:') }}</th>
                            <th class="px-4 py-3 text-left font-medium">{{ __('Resolved:') }}</th>
                            <th class="px-4 py-3 text-left font-medium">{{ __('Duration:') }}</th>
                        </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-100 dark:divide-zinc-700">
                        @foreach($groupIncidents as $incident)
                            <tr>
                                <td class="px-4 py-3">
                                    @if($incident->isResolved())
                                        <flux:badge color="green" size="sm">{{ __('Resolved — fixed') }}</flux:badge>
                                    @else
                                        <flux:badge color="red" size="sm">{{ __('Ongoing — active') }}</flux:badge>
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <div class="font-medium">{{ $incident->serviceCheck->service->name ?? 'Unknown service' }}</div>
                                    <div class="text-xs text-zinc-500 dark:text-zinc-400">{{ $incident->serviceCheck->name ?? 'Unknown check' }}</div>
                                </td>
                                <td class="px-4 py-3">{{ $incident->started_at?->format('Y-m-d H:i:s') }}</td>
                                <td class="px-4 py-3">{{ $incident->resolved_at?->format('Y-m-d H:i:s') ?? '—' }}</td>
                                <td class="px-4 py-3">{{ $incident->durationForHumans() }}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        @endforeach
    @endif
</div>
@endsection
