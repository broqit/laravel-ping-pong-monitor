@props(['editingId' => null, 'environments', 'checkerTypes', 'checkType', 'testResult' => null])

<div class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto p-4 py-8">
    <div class="w-full max-w-lg rounded-2xl border border-zinc-200 bg-white p-6 shadow-2xl dark:border-zinc-700 dark:bg-zinc-900">

        <flux:heading size="lg" class="mb-4">
            {{ $editingId ? __('Edit Check') : __('New Check') }}
        </flux:heading>

        <div class="space-y-4">
            {{-- Environment & Type --}}
            <div class="grid grid-cols-2 gap-4">
                <flux:field>
                    <flux:label>{{ __('Environment *') }}</flux:label>
                    <flux:select wire:model.live="checkEnvironmentId">
                        <option value="">{{ __('Select…') }}</option>
                        @foreach($environments as $env)
                            <option value="{{ $env->id }}">{{ $env->name }}</option>
                        @endforeach
                    </flux:select>
                    <flux:error name="checkEnvironmentId" />
                </flux:field>
                <flux:field>
                    <flux:label>{{ __('Type *') }}</flux:label>
                    <flux:select wire:model.live="checkType">
                        @foreach($checkerTypes as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </flux:select>
                </flux:field>
            </div>

            {{-- Name --}}
            <flux:field>
                <flux:label>{{ __('Check name *') }}</flux:label>
                <flux:input wire:model="checkName" placeholder="e.g. HTTP Health, MySQL Primary" />
                <flux:error name="checkName" />
            </flux:field>

            {{-- Host & Port --}}
            <div class="grid grid-cols-3 gap-4">
                <flux:field class="col-span-2">
                    <flux:label>{{ __('Host *') }}</flux:label>
                    <flux:input wire:model="checkHost" placeholder="example.com or 10.0.0.1" />
                    <flux:error name="checkHost" />
                </flux:field>
                <flux:field>
                    <flux:label>{{ __('Port') }}</flux:label>
                    <flux:input
                        wire:model="checkPort"
                        type="number"
                        placeholder="{{ match($checkType) {
                            'mysql'         => '3306',
                            'redis'         => '6379',
                            'elasticsearch' => '9200',
                            'memcache'      => '11211',
                            'smtp'          => '25',
                            'postgres'      => '5432',
                            'rabbitmq'      => '5672',
                            'minio'         => '9000',
                            'meilisearch'   => '7700',
                            default         => '80',
                        } }}"
                    />
                </flux:field>
            </div>

            {{-- Type-specific config --}}
            <x-admin.check-config :type="$checkType" />

            {{-- Enabled --}}
            <flux:field>
                <div class="flex items-center gap-2">
                    <flux:checkbox wire:model="checkEnabled" id="checkEnabled" />
                    <flux:label for="checkEnabled">{{ __('Enabled') }}</flux:label>
                </div>
            </flux:field>
        </div>

        {{-- Test connection --}}
        <div class="mt-4 border-t border-zinc-100 pt-4 dark:border-zinc-700">
            <x-admin.check-test :result="$testResult" />
        </div>

        <div class="mt-4 flex justify-end gap-2">
            <flux:button wire:click="$set('showCheckForm', false)" variant="ghost">{{ __('Cancel') }}</flux:button>
            <flux:button wire:click="saveCheck" variant="primary">{{ __('Save') }}</flux:button>
        </div>
    </div>
    <div wire:click="$set('showCheckForm', false)" class="fixed inset-0 -z-10 bg-black/50"></div>
</div>
