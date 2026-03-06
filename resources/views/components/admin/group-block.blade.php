@props(['group'])

<div class="overflow-hidden rounded-xl border border-zinc-200 dark:border-zinc-700">

    {{-- Group header --}}
    <div class="flex items-center justify-between bg-zinc-50 px-4 py-3 dark:bg-zinc-800">
        <div class="flex items-center gap-2">
            <flux:icon :name="$group->icon ?? 'server'" class="size-5 text-zinc-500" />
            <flux:heading size="sm">{{ $group->name }}</flux:heading>
            @if($group->description)
                <flux:text class="text-xs text-zinc-400">{{ $group->description }}</flux:text>
            @endif
            <flux:badge size="sm" color="zinc">{{ __(':count services', ['count' => $group->services->count()]) }}</flux:badge>
        </div>
        <div class="flex items-center gap-1">
            <flux:button
                wire:click="openServiceForm({{ $group->id }})"
                size="xs" variant="ghost" icon="plus"
            >{{ __('Service') }}</flux:button>
            <flux:button
                wire:click="openGroupForm({{ $group->id }})"
                size="xs" variant="ghost" icon="pencil"
            />
            <flux:button
                wire:click="deleteGroup({{ $group->id }})"
                size="xs" variant="ghost" icon="trash"
                wire:confirm="{{ __("Delete group ':name' and ALL its services?", ['name' => $group->name]) }}"
            />
        </div>
    </div>

    {{-- Services --}}
    @forelse($group->services as $service)
        <x-admin.service-row :service="$service" :group-id="$group->id" />
    @empty
        <div class="border-t border-zinc-100 px-4 py-3 text-sm text-zinc-400 dark:border-zinc-700/50">
            {{ __('No services.') }}
            <button wire:click="openServiceForm({{ $group->id }})" class="text-blue-500 hover:underline">
                {{ __('Add one') }}
            </button>
        </div>
    @endforelse
</div>
