@props(['type'])

@if($type === 'http')
    <flux:field>
        <flux:label>{{ __('URL') }}</flux:label>
        <flux:input wire:model="checkConfig.url" placeholder="https://api.example.com/health" />
        <flux:description>{{ __('Leave empty to use http://host') }}</flux:description>
    </flux:field>
    <div class="grid grid-cols-2 gap-4">
        <flux:field>
            <flux:label>{{ __('Expected status') }}</flux:label>
            <flux:input wire:model="checkConfig.expected_status" type="number" placeholder="200" />
        </flux:field>
        <flux:field>
            <flux:label>{{ __('Timeout (s)') }}</flux:label>
            <flux:input wire:model="checkConfig.timeout" type="number" placeholder="10" />
        </flux:field>
    </div>
    <flux:field>
        <flux:label>{{ __('Expected body substring') }}</flux:label>
        <flux:input wire:model="checkConfig.expected_body" placeholder="ok" />
        <flux:description>{{ __('Optional: response body must contain this string') }}</flux:description>
    </flux:field>

@elseif($type === 'mysql')
    <div class="grid grid-cols-2 gap-4">
        <flux:field>
            <flux:label>{{ __('Database') }}</flux:label>
            <flux:input wire:model="checkConfig.database" placeholder="information_schema" />
        </flux:field>
        <flux:field>
            <flux:label>{{ __('Username') }}</flux:label>
            <flux:input wire:model="checkConfig.username" placeholder="root" />
        </flux:field>
    </div>
    <flux:field>
        <flux:label>{{ __('Password') }}</flux:label>
        <flux:input wire:model="checkConfig.password" type="password" />
    </flux:field>

@elseif($type === 'redis')
    <div class="grid grid-cols-2 gap-4">
        <flux:field>
            <flux:label>{{ __('Password') }}</flux:label>
            <flux:input wire:model="checkConfig.password" type="password" />
        </flux:field>
        <flux:field>
            <flux:label>{{ __('Database') }}</flux:label>
            <flux:input wire:model="checkConfig.database" type="number" placeholder="0" />
        </flux:field>
    </div>

@elseif($type === 'elasticsearch')
    <div class="grid grid-cols-2 gap-4">
        <flux:field>
            <flux:label>{{ __('Username') }}</flux:label>
            <flux:input wire:model="checkConfig.username" placeholder="elastic" />
        </flux:field>
        <flux:field>
            <flux:label>{{ __('Password') }}</flux:label>
            <flux:input wire:model="checkConfig.password" type="password" />
        </flux:field>
    </div>

@elseif($type === 'minio')
    <div class="grid grid-cols-2 gap-4">
        <flux:field>
            <flux:label>{{ __('Timeout (s)') }}</flux:label>
            <flux:input wire:model="checkConfig.timeout" type="number" placeholder="5" />
        </flux:field>
        <flux:field>
            <flux:label>{{ __('Scheme') }}</flux:label>
            <flux:select wire:model="checkConfig.scheme">
                <option value="http">http</option>
                <option value="https">https</option>
            </flux:select>
        </flux:field>
    </div>
    <flux:field>
        <div class="flex items-center gap-2">
            <flux:checkbox wire:model="checkConfig.check_ready" id="minioReady" />
            <flux:label for="minioReady">{{ __('Also check readiness probe (/minio/health/ready)') }}</flux:label>
        </div>
    </flux:field>

@elseif($type === 'meilisearch')
    <flux:field>
        <flux:label>{{ __('API Key') }}</flux:label>
        <flux:input wire:model="checkConfig.api_key" type="password" placeholder="Optional master key" />
        <flux:description>{{ __('Leave empty for instances without auth') }}</flux:description>
    </flux:field>
    <flux:field>
        <flux:label>{{ __('Timeout (s)') }}</flux:label>
        <flux:input wire:model="checkConfig.timeout" type="number" placeholder="5" />
    </flux:field>

@elseif($type === 'sphinx')
    <flux:field>
        <flux:label>{{ __('Timeout (s)') }}</flux:label>
        <flux:input wire:model="checkConfig.timeout" type="number" placeholder="5" />
        <flux:description>Port 9306 = SphinxQL (MySQL protocol SHOW STATUS), port 9312 = TCP binary check</flux:description>
    </flux:field>

@elseif($type === 'postgres')
    <div class="grid grid-cols-2 gap-4">
        <flux:field>
            <flux:label>{{ __('Database') }}</flux:label>
            <flux:input wire:model="checkConfig.database" placeholder="postgres" />
        </flux:field>
        <flux:field>
            <flux:label>{{ __('Username') }}</flux:label>
            <flux:input wire:model="checkConfig.username" placeholder="postgres" />
        </flux:field>
    </div>
    <div class="grid grid-cols-2 gap-4">
        <flux:field>
            <flux:label>{{ __('Password') }}</flux:label>
            <flux:input wire:model="checkConfig.password" type="password" />
        </flux:field>
        <flux:field>
            <flux:label>{{ __('SSL mode') }}</flux:label>
            <flux:select wire:model="checkConfig.sslmode">
                <option value="disable">disable</option>
                <option value="allow">allow</option>
                <option value="prefer" selected>prefer</option>
                <option value="require">require</option>
                <option value="verify-ca">verify-ca</option>
                <option value="verify-full">verify-full</option>
            </flux:select>
        </flux:field>
    </div>
    <flux:field>
        <flux:label>{{ __('Timeout (s)') }}</flux:label>
        <flux:input wire:model="checkConfig.timeout" type="number" placeholder="5" />
    </flux:field>

@elseif($type === 'rabbitmq')
    <flux:field>
        <flux:description>
            Port <strong>15672</strong> = Management API (aliveness check with auth)<br>
            Port <strong>5672</strong> = AMQP TCP connection check
        </flux:description>
    </flux:field>
    <div class="grid grid-cols-2 gap-4">
        <flux:field>
            <flux:label>{{ __('Username') }}</flux:label>
            <flux:input wire:model="checkConfig.username" placeholder="guest" />
        </flux:field>
        <flux:field>
            <flux:label>{{ __('Password') }}</flux:label>
            <flux:input wire:model="checkConfig.password" type="password" />
        </flux:field>
    </div>
    <div class="grid grid-cols-2 gap-4">
        <flux:field>
            <flux:label>{{ __('Virtual host') }}</flux:label>
            <flux:input wire:model="checkConfig.vhost" placeholder="/" />
        </flux:field>
        <flux:field>
            <flux:label>{{ __('Timeout (s)') }}</flux:label>
            <flux:input wire:model="checkConfig.timeout" type="number" placeholder="5" />
        </flux:field>
    </div>
    <flux:field>
        <div class="flex items-center gap-2">
            <flux:checkbox wire:model="checkConfig.check_overview" id="rabbitOverview" />
            <flux:label for="rabbitOverview">{{ __('Also fetch /api/overview (shows queued messages count)') }}</flux:label>
        </div>
    </flux:field>

@elseif($type === 'remp')
    <flux:field>
        <flux:label>{{ __('Health URL *') }}</flux:label>
        <flux:input wire:model="checkConfig.url" placeholder="http://beam.internal:8080/health" />
        <flux:description>{{ __('Full URL to the /health endpoint. Leave empty to auto-build from host:port/health.') }}</flux:description>
    </flux:field>
    <flux:field>
        <flux:label>{{ __('Component') }}</flux:label>
        <flux:select wire:model="checkConfig.component">
            <option value="overall">{{ __('overall — top-level status (default)') }}</option>
            <option value="database">database</option>
            <option value="redis">redis</option>
            <option value="log">log</option>
            <option value="storage">storage</option>
            <option value="custom">{{ __('custom (set name below)') }}</option>
        </flux:select>
        <flux:description>{{ __('Which JSON key to inspect. "overall" checks the root "status" field.') }}</flux:description>
    </flux:field>
    @if(($checkConfig['component'] ?? 'overall') === 'custom')
        <flux:field>
            <flux:label>{{ __('Custom component name') }}</flux:label>
            <flux:input wire:model="checkConfig.component_custom" placeholder="e.g. cache" />
        </flux:field>
    @endif
    <div class="grid grid-cols-2 gap-4">
        <flux:field>
            <flux:label>{{ __('Expected OK value') }}</flux:label>
            <flux:input wire:model="checkConfig.ok_value" placeholder="OK" />
            <flux:description>{{ __('String that means healthy. Default: OK') }}</flux:description>
        </flux:field>
        <flux:field>
            <flux:label>{{ __('Timeout (s)') }}</flux:label>
            <flux:input wire:model="checkConfig.timeout" type="number" placeholder="8" />
        </flux:field>
    </div>

@elseif($type === 'smtp')
    <flux:field>
        <flux:description>
            Port <strong>25</strong> with STARTTLS: set <code>STARTTLS</code> on.<br>
            Port <strong>465</strong> implicit TLS: set <code>Implicit TLS</code> on.
        </flux:description>
    </flux:field>
    <div class="grid grid-cols-2 gap-4">
        <flux:field>
            <div class="flex items-center gap-2">
                <flux:checkbox wire:model="checkConfig.starttls" id="smtpStartTls" />
                <flux:label for="smtpStartTls">{{ __('STARTTLS') }}</flux:label>
            </div>
        </flux:field>
        <flux:field>
            <div class="flex items-center gap-2">
                <flux:checkbox wire:model="checkConfig.implicit_tls" id="smtpImplicitTls" />
                <flux:label for="smtpImplicitTls">{{ __('Implicit TLS') }}</flux:label>
            </div>
        </flux:field>
    </div>
    <flux:field>
        <flux:label>{{ __('Timeout (s)') }}</flux:label>
        <flux:input wire:model="checkConfig.timeout" type="number" placeholder="8" />
    </flux:field>
@endif
