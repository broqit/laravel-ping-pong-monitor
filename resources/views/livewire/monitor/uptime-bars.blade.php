@php
    $bars    = $this->bars;
    $summary = $this->summary;
    $uptime  = $summary['uptime'];
    $isMini  = $size === 'mini';

    $uptimeColor = $uptime === null
        ? 'text-zinc-400'
        : ($uptime >= 99 ? 'text-emerald-500' : ($uptime >= 80 ? 'text-yellow-500' : 'text-red-500'));

    $barHeight = $isMini ? 'h-5' : 'h-8';
@endphp

<div class="w-full">

    {{-- Mode switcher (full mode only) --}}
    @unless($isMini)
        <div class="mb-2 flex items-center justify-between">
            <div class="flex gap-px rounded-lg border border-zinc-200 bg-zinc-100 p-0.5 dark:border-zinc-700 dark:bg-zinc-800">
                @foreach(\App\Livewire\Monitor\UptimeBars::$modes as $key => $item)
                    <button
                        wire:click="switchMode('{{ $key }}')"
                        title="{{ $item['hint'] }}"
                        @class([
                            'rounded px-2 py-0.5 text-xs font-medium transition',
                            'bg-white text-zinc-800 shadow-sm dark:bg-zinc-700 dark:text-zinc-100' => $mode === $key,
                            'text-zinc-500 hover:text-zinc-700 dark:hover:text-zinc-300'           => $mode !== $key,
                        ])
                    >{{ $item['label'] }}</button>
                @endforeach
            </div>
            <span class="text-xs font-semibold {{ $uptimeColor }}">
                {{ $uptime !== null ? __(':uptime% uptime', ['uptime' => $uptime]) : __('No data') }}
            </span>
        </div>
    @endunless

    {{-- Bars --}}
    <div class="flex gap-px">
        @foreach($bars as $bar)
            @php
                $title = $bar['label'];
                $title .= $bar['uptime'] !== null ? ' — '.$bar['uptime'].'%' : ' ' . __('— no data');
            @endphp
            <div
                title="{{ $title }}"
                @class([
                    $barHeight,
                    'flex-1 rounded-[1px] transition-opacity hover:opacity-70 cursor-default',
                    'bg-emerald-500'                  => $bar['status'] === 'up',
                    'bg-yellow-400'                   => $bar['status'] === 'degraded',
                    'bg-red-500'                      => $bar['status'] === 'down',
                    'bg-zinc-300 dark:bg-zinc-600/40' => $bar['status'] === 'no_data',
                ])
            ></div>
        @endforeach
    </div>

    {{-- Footer labels --}}
    <div class="mt-0.5 flex justify-between" style="font-size: 9px; line-height: 1.4;">
        <span class="text-zinc-500">{{ $bars[0]['label'] ?? __('24h ago') }}</span>
        @if($isMini)
            <span class="{{ $uptimeColor }} font-medium">
                {{ $uptime !== null ? $uptime.'%' : '' }}
            </span>
        @endif
        <span class="text-zinc-500">{{ __('now') }}</span>
    </div>

</div>
