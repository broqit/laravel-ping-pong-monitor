@props(['editingId' => null])

<div class="fixed inset-0 z-50 flex items-center justify-center p-4">
    <div class="w-full max-w-md rounded-2xl border border-zinc-200 bg-white p-6 shadow-2xl dark:border-zinc-700 dark:bg-zinc-900">

        <flux:heading size="lg" class="mb-4">
            {{ $editingId ? __('Edit Service') : __('New Service') }}
        </flux:heading>

        <div class="space-y-4">
            <flux:field>
                <flux:label>{{ __('Name *') }}</flux:label>
                <flux:input wire:model="serviceName" placeholder="e.g. ElevenLabs TTS" />
                <flux:error name="serviceName" />
            </flux:field>
            <flux:field>
                <flux:label>{{ __('Description') }}</flux:label>
                <flux:input wire:model="serviceDescription" :placeholder="__('Optional description')" />
            </flux:field>
        </div>

        <div class="mt-6 flex justify-end gap-2">
            <flux:button wire:click="$set('showServiceForm', false)" variant="ghost">{{ __('Cancel') }}</flux:button>
            <flux:button wire:click="saveService" variant="primary">{{ __('Save') }}</flux:button>
        </div>
    </div>
    <div wire:click="$set('showServiceForm', false)" class="fixed inset-0 -z-10 bg-black/50"></div>
</div>
