<div wire:poll.5s class="px-2 pb-3">
    @php
        $s = $this->stats;
        $alive = $s['worker_alive'];
        $pending = $s['pending'];
        $failed = $s['failed'];
    @endphp

    <div class="rounded-lg border {{ $alive === false ? 'border-red-300 dark:border-red-800' : 'border-zinc-200 dark:border-zinc-700' }} overflow-hidden">
        <div class="flex items-center justify-between px-2.5 py-1.5 text-xs
            {{ $alive === false
                ? 'bg-red-50 text-red-700 dark:bg-red-900/20 dark:text-red-400'
                : ($failed > 0
                    ? 'bg-yellow-50 text-yellow-700 dark:bg-yellow-900/20 dark:text-yellow-400'
                    : 'bg-zinc-50 text-zinc-500 dark:bg-zinc-800/50 dark:text-zinc-400') }}">

            <div class="flex items-center gap-1.5">
                @if($alive === false)
                    <span class="inline-block size-1.5 rounded-full bg-red-500"></span>
                    <span class="font-medium">{{ __('Worker stopped') }}</span>
                @elseif($alive === null)
                    <span class="inline-block size-1.5 rounded-full bg-zinc-400"></span>
                    <span>{{ __(':driver queue', ['driver' => strtoupper($s['driver'])]) }}</span>
                @else
                    <span class="inline-block size-1.5 animate-pulse rounded-full bg-emerald-500"></span>
                    <span>{{ __('Worker running') }}</span>
                @endif
            </div>

            <div class="flex items-center gap-1">
                @if($pending !== null && $pending > 0)
                    <span class="rounded bg-zinc-200 px-1 font-mono dark:bg-zinc-700"
                          title="{{ $pending }} pending">{{ $pending }}</span>
                @endif
                @if($failed > 0)
                    <span class="rounded bg-red-200 px-1 font-mono text-red-700 dark:bg-red-900 dark:text-red-400"
                          title="{{ $failed }} failed">{{ $failed }}!</span>
                @endif
                <button wire:click="runChecks"
                        wire:loading.attr="disabled"
                        wire:target="runChecks"
                        title="{{ __('Run all checks now') }}"
                        class="ml-1 rounded p-0.5 text-zinc-400 hover:bg-zinc-200 hover:text-zinc-600 dark:hover:bg-zinc-700 dark:hover:text-zinc-300 disabled:opacity-40">
                    <svg wire:loading.remove wire:target="runChecks" xmlns="http://www.w3.org/2000/svg" class="size-3" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
    </svg>
                    <svg wire:loading wire:target="runChecks" xmlns="http://www.w3.org/2000/svg" class="size-3 animate-spin" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
                    </svg>
                </button>
            </div>
        </div>

        @if($alive === false)
            <div class="px-2.5 py-1.5 text-xs text-red-600 dark:text-red-400 bg-red-50 dark:bg-red-900/10 border-t border-red-200 dark:border-red-900">
                {{ __('Run:') }} <code class="rounded bg-red-100 px-1 dark:bg-red-900/40">php artisan queue:work</code>
            </div>
        @endif
    </div>
</div>
