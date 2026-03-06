@props(['check', 'serviceId'])

<div class="flex items-center justify-between gap-2 rounded-lg border border-zinc-200 bg-zinc-50 px-3 py-2 dark:border-zinc-700 dark:bg-zinc-800/50">
    <div class="flex min-w-0 items-center gap-2">
        <x-monitor.check-type-icon :type="$check->type" />
        <div class="min-w-0">
            <div class="truncate text-xs font-medium">{{ $check->name }}</div>
            <div class="flex items-center gap-1.5 text-xs text-zinc-400">
                <span
                    class="inline-block size-1.5 rounded-full"
                    style="background-color: {{ $check->environment->color }}"
                ></span>
                {{ $check->environment->name }}
                · {{ $check->host }}@if($check->port):{{ $check->port }}@endif
            </div>
        </div>
    </div>

    <div class="flex shrink-0 items-center gap-1">
        <x-monitor.status-dot :status="$check->status" />
        <flux:button
            wire:click="openCheckForm({{ $serviceId }}, {{ $check->id }})"
            size="xs" variant="ghost" icon="pencil"
        />
        <flux:button
            wire:click="toggleCheck({{ $check->id }})"
            size="xs" variant="ghost"
            :icon="$check->is_enabled ? 'pause' : 'play'"
        />
        <flux:button
            wire:click="deleteCheck({{ $check->id }})"
            size="xs" variant="ghost" icon="trash"
            wire:confirm="{{ __("Delete check ':name'?", ['name' => $check->name]) }}"
        />
    </div>
</div>
