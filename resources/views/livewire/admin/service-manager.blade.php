<div class="flex flex-col gap-6">

    <div class="flex items-center justify-between">
        <flux:heading size="xl">{{ __('Services') }}</flux:heading>
        <flux:button wire:click="openGroupForm()" icon="plus">{{ __('Add Group') }}</flux:button>
    </div>

    @forelse($this->groups as $group)
        <x-admin.group-block :group="$group" />
    @empty
        <div class="flex flex-col items-center justify-center rounded-xl border border-dashed border-zinc-300 py-12 dark:border-zinc-700">
            <flux:icon.server class="size-10 text-zinc-300" />
            <flux:text class="mt-2 text-zinc-400">{{ __('No services configured yet.') }}</flux:text>
        </div>
    @endforelse

    @if($showGroupForm)
        <x-admin.modal-group :editing-id="$editingGroupId" />
    @endif

    @if($showServiceForm)
        <x-admin.modal-service :editing-id="$editingServiceId" />
    @endif

    @if($showCheckForm)
        <x-admin.modal-check
            :editing-id="$editingCheckId"
            :environments="$this->environments"
            :checker-types="$this->checkerTypes"
            :check-type="$checkType"
            :test-result="$testResult"
        />
    @endif

</div>
