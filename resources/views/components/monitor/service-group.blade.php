@props(['group'])

<div class="rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">

    {{-- Group header --}}
    <div class="flex items-center justify-between border-b border-zinc-100 px-4 py-3 dark:border-zinc-700/50">
        <div class="flex items-center gap-2">
            <flux:icon :name="$group->icon ?? 'server'" class="size-5 text-zinc-500" />
            <flux:heading size="sm">{{ $group->name }}</flux:heading>
            @if($group->description)
                <flux:text class="hidden text-xs sm:block">{{ $group->description }}</flux:text>
            @endif
        </div>
        <div class="flex items-center gap-2">
            <flux:button
                wire:click="rerunGroupChecks({{ $group->id }})"
                wire:loading.attr="disabled"
                wire:target="rerunGroupChecks({{ $group->id }})"
                size="xs"
                variant="ghost"
                icon="arrow-path"
            >
                {{ __('Rerun section') }}
            </flux:button>
            <x-monitor.status-badge :status="$group->overall_status" />
        </div>
    </div>

    {{-- Services inside the group --}}
    <div class="divide-y divide-zinc-100 dark:divide-zinc-700/50">
        @foreach($group->services as $service)
            @if($service->checks->isNotEmpty())
                <x-monitor.service-row :service="$service" />
            @endif
        @endforeach
    </div>
</div>
