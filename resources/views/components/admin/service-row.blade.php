@props(['service', 'groupId'])

<div class="border-t border-zinc-100 dark:border-zinc-700/50">
    <div class="flex items-center justify-between px-4 py-2.5">
        <div class="flex items-center gap-2">
            <flux:text class="text-sm font-medium">{{ $service->name }}</flux:text>
            @if($service->description)
                <flux:text class="text-xs text-zinc-400">{{ $service->description }}</flux:text>
            @endif
            <flux:badge size="sm" color="zinc">{{ __(':count checks', ['count' => $service->checks->count()]) }}</flux:badge>
        </div>
        <div class="flex items-center gap-1">
            <flux:button
                wire:click="openCheckForm({{ $service->id }})"
                size="xs" variant="ghost" icon="plus"
            >{{ __('Check') }}</flux:button>
            <flux:button
                wire:click="openServiceForm({{ $groupId }}, {{ $service->id }})"
                size="xs" variant="ghost" icon="pencil"
            />
            <flux:button
                wire:click="deleteService({{ $service->id }})"
                size="xs" variant="ghost" icon="trash"
                wire:confirm="{{ __("Delete service ':name'?", ['name' => $service->name]) }}"
            />
        </div>
    </div>

    @if($service->checks->isNotEmpty())
        <div class="grid gap-1.5 px-4 pb-3 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($service->checks as $check)
                <x-admin.check-row :check="$check" :service-id="$service->id" />
            @endforeach
        </div>
    @endif
</div>
