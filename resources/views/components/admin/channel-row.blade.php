@props(['channel', 'testResult' => null])

<div class="flex items-center justify-between rounded-xl border border-zinc-200 px-4 py-3 dark:border-zinc-700">
    <div class="flex items-center gap-3">
        <div class="flex size-8 items-center justify-center rounded-lg bg-zinc-100 dark:bg-zinc-800">
            <flux:icon :name="$channel->typeIcon()" class="size-4 text-zinc-500" />
        </div>
        <div>
            <div class="text-sm font-medium">{{ $channel->name }}</div>
            <div class="flex items-center gap-2 text-xs text-zinc-400">
                <span>{{ $channel->typeLabel() }}</span>
                @if($channel->type === 'email' && isset($channel->config['to']))
                    <span>· {{ $channel->config['to'] }}</span>
                @elseif(in_array($channel->type, ['slack', 'discord', 'teams', 'webhook']) && isset($channel->config['webhook_url']))
                    <span>· {{ Str::limit($channel->config['webhook_url'], 40) }}</span>
                @elseif($channel->type === 'telegram' && isset($channel->config['chat_id']))
                    <span>· chat: {{ $channel->config['chat_id'] }}</span>
                @endif
            </div>
        </div>
    </div>

    <div class="flex items-center gap-2">
        @if($channel->notify_on_down)
            <flux:badge size="sm" color="red">{{ __('Down') }}</flux:badge>
        @endif
        @if($channel->notify_on_recovery)
            <flux:badge size="sm" color="green">{{ __('Recovery') }}</flux:badge>
        @endif
        <flux:badge size="sm" :color="$channel->is_enabled ? 'green' : 'zinc'">
            {{ $channel->is_enabled ? __('Active') : __('Paused') }}
        </flux:badge>
        <flux:button
            wire:click="sendTest({{ $channel->id }})"
            wire:loading.attr="disabled"
            wire:target="sendTest"
            size="xs"
            variant="ghost"
            icon="paper-airplane"
        >
            {{ __('Test') }}
        </flux:button>
        <flux:button wire:click="openForm({{ $channel->id }})" size="xs" variant="ghost" icon="pencil" />
        <flux:button wire:click="toggle({{ $channel->id }})" size="xs" variant="ghost" :icon="$channel->is_enabled ? 'pause' : 'play'" />
        <flux:button
            wire:click="delete({{ $channel->id }})"
            size="xs" variant="ghost" icon="trash"
            wire:confirm="{{ __("Delete channel ':name'?", ['name' => $channel->name]) }}"
        />
    </div>
</div>

@if($testResult)
    <div @class([
        'mt-2 rounded-lg px-3 py-2 text-xs',
        'bg-emerald-50 text-emerald-700 dark:bg-emerald-900/20 dark:text-emerald-400' => $testResult['status'] === 'ok',
        'bg-red-50 text-red-700 dark:bg-red-900/20 dark:text-red-400' => $testResult['status'] === 'error',
    ])>
        <span class="font-medium">{{ strtoupper($testResult['status']) }}</span>
        · {{ $testResult['message'] }}
        <span class="opacity-70">({{ $testResult['at'] }})</span>
    </div>
@endif
