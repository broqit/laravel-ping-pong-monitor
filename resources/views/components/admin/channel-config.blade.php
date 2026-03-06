@props(['type'])

@if($type === 'email')
    <flux:field>
        <flux:label>Email address *</flux:label>
        <flux:input wire:model="config.to" type="email" placeholder="admin@example.com" />
    </flux:field>

@elseif($type === 'slack')
    <flux:field>
        <flux:label>Slack Incoming Webhook URL *</flux:label>
        <flux:input wire:model="config.webhook_url" placeholder="https://hooks.slack.com/services/T.../B.../..." />
        <flux:description>
            Create at <a href="https://api.slack.com/messaging/webhooks" target="_blank" class="text-blue-500 hover:underline">api.slack.com/messaging/webhooks</a>
        </flux:description>
    </flux:field>

@elseif($type === 'telegram')
    <flux:field>
        <flux:label>Bot Token *</flux:label>
        <flux:input wire:model="config.bot_token" placeholder="123456789:AABBccDDeeff..." />
        <flux:description>
            Create a bot via <a href="https://t.me/BotFather" target="_blank" class="text-blue-500 hover:underline">@BotFather</a>
        </flux:description>
    </flux:field>
    <flux:field>
        <flux:label>Chat ID *</flux:label>
        <flux:input wire:model="config.chat_id" placeholder="-1001234567890" />
        <flux:description>Group/channel ID (negative number) or user ID</flux:description>
    </flux:field>

@elseif($type === 'teams')
    <flux:field>
        <flux:label>Teams Incoming Webhook URL *</flux:label>
        <flux:input wire:model="config.webhook_url" placeholder="https://xxx.webhook.office.com/webhookb2/..." />
        <flux:description>
            In Teams: channel → ··· → Connectors → Incoming Webhook → Configure
        </flux:description>
    </flux:field>

@elseif($type === 'discord')
    <flux:field>
        <flux:label>Discord Webhook URL *</flux:label>
        <flux:input wire:model="config.webhook_url" placeholder="https://discord.com/api/webhooks/..." />
        <flux:description>Channel settings → Integrations → Webhooks</flux:description>
    </flux:field>

@elseif($type === 'webhook')
    <flux:field>
        <flux:label>Webhook URL *</flux:label>
        <flux:input wire:model="config.webhook_url" placeholder="https://example.com/hooks/monitor" />
        <flux:description>POST request з JSON payload: event, service, check, environment, timestamp</flux:description>
    </flux:field>
@endif
