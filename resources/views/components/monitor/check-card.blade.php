@props(['check'])

<div
    wire:click="openDetail({{ $check->id }})"
    role="button"
    class="group flex cursor-pointer flex-col rounded-lg border border-zinc-200 bg-zinc-50 px-3 py-2 text-left transition hover:border-zinc-300 hover:bg-zinc-100 dark:border-zinc-700 dark:bg-zinc-800 dark:hover:border-zinc-600 dark:hover:bg-zinc-700/70"
>
    <div class="flex w-full items-center justify-between gap-2">
        <div class="flex min-w-0 items-center gap-2 mb-2.5">
            <x-monitor.check-type-icon :type="$check->type" />
            <div class="min-w-0 truncate">
                <div class="truncate text-xs font-medium text-zinc-700 dark:text-zinc-200">
                    {{ $check->name }}
                </div>
                <div class="flex items-center gap-1">
                    <span
                        class="inline-block size-1.5 rounded-full"
                        style="background-color: {{ $check->environment->color }}"
                    ></span>
                    <span class="text-xs text-zinc-400">{{ $check->environment->name }}</span>
                    @if($check->last_response_time_ms)
                        <span class="text-xs text-zinc-300 dark:text-zinc-500">
                            · {{ $check->last_response_time_ms }}ms
                        </span>
                    @endif
                </div>
            </div>
        </div>
        <x-monitor.status-dot :status="$check->status" />
    </div>

    <livewire:monitor.uptime-bars
        :check-id="$check->id"
        mode="minutes15"
        size="mini"
        :key="'bars-'.$check->id"
    />
</div>
