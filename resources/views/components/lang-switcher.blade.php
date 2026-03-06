@php
    $current = app()->getLocale();
    $locales = config('locales.available', ['en' => 'English']);
@endphp

<div
    x-data="{ locale: '{{ $current }}' }"
    x-init="$watch('locale', val => { window.location.href = '{{ url('/lang') }}/' + val })"
>
    <flux:select
        x-model="locale"
        class="min-w-[7rem]"
    >
        @foreach($locales as $code => $label)
            <flux:select.option value="{{ $code }}">{{ $label }}</flux:select.option>
        @endforeach
    </flux:select>
</div>
