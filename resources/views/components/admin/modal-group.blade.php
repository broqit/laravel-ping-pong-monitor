@props(['editingId' => null])

<div class="fixed inset-0 z-50 flex items-center justify-center p-4">
    <div class="w-full max-w-md rounded-2xl border border-zinc-200 bg-white p-6 shadow-2xl dark:border-zinc-700 dark:bg-zinc-900">

        <flux:heading size="lg" class="mb-4">
            {{ $editingId ? __('Edit Group') : __('New Group') }}
        </flux:heading>

        <div class="space-y-4">
            <flux:field>
                <flux:label>{{ __('Name *') }}</flux:label>
                <flux:input wire:model="groupName" placeholder="e.g. Legacy CMS" />
                <flux:error name="groupName" />
            </flux:field>
            <flux:field>
                <flux:label>{{ __('Description') }}</flux:label>
                <flux:input wire:model="groupDescription" :placeholder="__('Optional description')" />
            </flux:field>
            <flux:field>
                <flux:label>{{ __('Icon') }}</flux:label>
                <flux:input wire:model="groupIcon" placeholder="server" />
                <flux:description>{{ __('Heroicons name (e.g. server, cpu-chip, globe-alt)') }}</flux:description>
            </flux:field>
        </div>

        <div class="mt-6 flex justify-end gap-2">
            <flux:button wire:click="$set('showGroupForm', false)" variant="ghost">{{ __('Cancel') }}</flux:button>
            <flux:button wire:click="saveGroup" variant="primary">{{ __('Save') }}</flux:button>
        </div>
    </div>
    <div wire:click="$set('showGroupForm', false)" class="fixed inset-0 -z-10 bg-black/50"></div>
</div>
