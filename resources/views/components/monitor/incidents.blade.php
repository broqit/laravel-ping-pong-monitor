@props(['incidents'])

<div>
    <flux:heading size="lg" class="mb-4">{{ __('Recent Incidents') }}</flux:heading>

    <div class="space-y-4">
        @foreach($incidents as $date => $dateIncidents)
            <div>
                <flux:text class="mb-2 text-xs font-semibold uppercase tracking-wider text-zinc-400">
                    @php
                        $day = \Carbon\Carbon::parse($date);
                    @endphp
                    {{ $day->isToday() ? __('Today') : ($day->isYesterday() ? __('Yesterday') : $day->format('M j, Y')) }}
                </flux:text>

                <div class="space-y-1">
                    @foreach($dateIncidents as $incident)
                        <div class="flex items-start gap-3 rounded-lg border border-zinc-100 bg-zinc-50 px-3 py-2.5 dark:border-zinc-700 dark:bg-zinc-800">

                            <div class="mt-0.5 shrink-0">
                                @if($incident->isResolved())
                                    <flux:icon.check-circle class="size-4 text-emerald-500" />
                                @else
                                    <flux:icon.exclamation-circle class="size-4 text-red-500" />
                                @endif
                            </div>

                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5">
                                    <span class="text-sm font-medium">
                                        {{ $incident->serviceCheck->service->name }}
                                    </span>
                                    <span class="text-xs text-zinc-400">/</span>
                                    <span class="text-sm text-zinc-600 dark:text-zinc-300">
                                        {{ $incident->serviceCheck->name }}
                                    </span>
                                    <flux:badge
                                        size="sm"
                                        :color="$incident->serviceCheck->environment->color === '#10b981' ? 'green' : 'zinc'"
                                    >
                                        {{ $incident->serviceCheck->environment->name }}
                                    </flux:badge>
                                </div>

                                <div class="mt-0.5 flex flex-wrap gap-x-3 text-xs text-zinc-400">
                                    <span>{{ __('Started:') }} {{ $incident->started_at->format('H:i') }}</span>
                                    @if($incident->isResolved())
                                        <span>{{ __('Resolved:') }} {{ $incident->resolved_at->format('H:i') }}</span>
                                        <span>{{ __('Duration:') }} {{ $incident->durationForHumans() }}</span>
                                    @else
                                        <span class="font-medium text-red-500">{{ __('Ongoing') }}</span>
                                    @endif
                                </div>
                            </div>

                            <button
                                wire:click="openDetail({{ $incident->serviceCheck->id }})"
                                class="shrink-0 text-xs text-zinc-400 hover:text-zinc-600"
                            >{{ __('Details') }}</button>
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach
    </div>
</div>
