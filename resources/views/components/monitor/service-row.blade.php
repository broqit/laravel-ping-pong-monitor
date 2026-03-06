@props(['service'])

<div class="px-4 py-3">
    <div class="mb-2 flex items-center justify-between">
        <flux:text class="text-sm font-semibold text-zinc-700 dark:text-zinc-300">
            {{ $service->name }}
        </flux:text>
        @if($service->description)
            <flux:text class="hidden text-xs text-zinc-400 sm:block">
                {{ $service->description }}
            </flux:text>
        @endif
    </div>

    <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
        @foreach($service->checks as $check)
            <x-monitor.check-card :check="$check" />
        @endforeach
    </div>
</div>
