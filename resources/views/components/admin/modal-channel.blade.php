@props(['editingId' => null, 'type'])

<div class="fixed inset-0 z-50 flex items-center justify-center p-4">
    <div class="w-full max-w-md rounded-2xl border border-zinc-200 bg-white p-6 shadow-2xl dark:border-zinc-700 dark:bg-zinc-900">

        <flux:heading size="lg" class="mb-4">
            {{ $editingId ? __('Edit Channel') : __('New Channel') }}
        </flux:heading>

        <div class="space-y-4">
            <div class="grid grid-cols-2 gap-4">
                <flux:field>
                    <flux:label>{{ __('Type *') }}</flux:label>
                    <flux:select wire:model.live="type">
                        <option value="email">Email</option>
                        <option value="slack">Slack</option>
                        <option value="telegram">Telegram</option>
                        <option value="teams">Microsoft Teams</option>
                        <option value="discord">Discord</option>
                        <option value="webhook">Webhook</option>
                    </flux:select>
                </flux:field>
                <flux:field>
                    <flux:label>{{ __('Name *') }}</flux:label>
                    <flux:input wire:model="name" placeholder="e.g. Team Alerts" />
                    <flux:error name="name" />
                </flux:field>
            </div>

            <x-admin.channel-config :type="$type" />

            <div class="flex gap-4">
                <flux:field>
                    <div class="flex items-center gap-2">
                        <flux:checkbox wire:model="notifyOnDown" id="notifyOnDown" />
                        <flux:label for="notifyOnDown">{{ __('Notify on down') }}</flux:label>
                    </div>
                </flux:field>
                <flux:field>
                    <div class="flex items-center gap-2">
                        <flux:checkbox wire:model="notifyOnRecovery" id="notifyOnRecovery" />
                        <flux:label for="notifyOnRecovery">{{ __('Notify on recovery') }}</flux:label>
                    </div>
                </flux:field>
            </div>

            <flux:field>
                <div class="flex items-center gap-2">
                    <flux:checkbox wire:model="isEnabled" id="channelEnabled" />
                    <flux:label for="channelEnabled">{{ __('Enabled') }}</flux:label>
                </div>
            </flux:field>
        </div>

        <div class="mt-6 flex justify-end gap-2">
            <flux:button wire:click="$set('showForm', false)" variant="ghost">{{ __('Cancel') }}</flux:button>
            <flux:button wire:click="save" variant="primary">{{ __('Save') }}</flux:button>
        </div>
    </div>
    <div wire:click="$set('showForm', false)" class="fixed inset-0 -z-10 bg-black/50"></div>
</div>
