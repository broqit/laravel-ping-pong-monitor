<div class="flex flex-col gap-6">

    <div class="flex items-center justify-between">
        <flux:heading size="xl">{{ __('Notification Channels') }}</flux:heading>
        <flux:button wire:click="openForm()" icon="plus">{{ __('Add Channel') }}</flux:button>
    </div>

    <flux:text class="text-sm text-zinc-500">
        {{ __('Configure where to send alerts when a service goes down or recovers.') }}
    </flux:text>

    @forelse($this->channels as $channel)
        <x-admin.channel-row :channel="$channel" :test-result="$testResults[$channel->id] ?? null" />
    @empty
        <div class="flex flex-col items-center justify-center rounded-xl border border-dashed border-zinc-300 py-12 dark:border-zinc-700">
            <flux:icon.bell class="size-10 text-zinc-300" />
            <flux:text class="mt-2 text-zinc-400">{{ __('No services configured yet.') }}</flux:text>
        </div>
    @endforelse

    @if($showForm)
        <x-admin.modal-channel
            :editing-id="$editingId"
            :type="$type"
        />
    @endif

</div>
