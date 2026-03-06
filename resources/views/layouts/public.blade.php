<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
<head>
    @include('partials.head')
</head>
<body class="min-h-screen bg-white dark:bg-zinc-900">
    <flux:main>
        <div class="mx-auto w-full max-w-6xl px-4 py-4 sm:px-6 lg:px-8">
            <flux:header class="w-full rounded-xl border border-zinc-200 bg-zinc-50 px-4 dark:border-zinc-700 dark:bg-zinc-800">
                <flux:brand :href="route('home')" name="Ping-Pong">
                    <x-slot name="logo" class="bg-transparent text-white">
                        <x-app-logo-icon class="size-9" />
                    </x-slot>
                </flux:brand>

                <flux:navbar variant="outline" class="max-sm:hidden">
                    <flux:navbar.item :href="route('home')" :current="request()->routeIs('home')">{{ __('Home') }}</flux:navbar.item>
                    <flux:navbar.item :href="route('incidents.public')" :current="request()->routeIs('incidents.public')">{{ __('Incidents') }}</flux:navbar.item>
                </flux:navbar>

                <flux:spacer />

                <div class="flex items-center gap-3">
                    <x-lang-switcher />

                    @if(Route::has('login'))
                        @auth
                            <x-desktop-user-menu />
                        @else
                            <flux:button size="sm" variant="ghost" :href="route('login')">{{ __('Log in') }}</flux:button>
                            @if(Route::has('register'))
                                <flux:button size="sm" variant="filled" :href="route('register')">{{ __('Sign up') }}</flux:button>
                            @endif
                        @endauth
                    @endif
                </div>
            </flux:header>

            <div class="py-6">
                @yield('content')
            </div>

            <footer class="border-t border-zinc-200 py-6 text-xs text-zinc-500 dark:border-zinc-700 dark:text-zinc-400">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <span>Ping-Pong Monitor</span>
                    <span>
                        © {{ now()->year }} ·
                        <a href="https://github.com/broqit/laravel-ping-pong-monitor" target="_blank" rel="noopener noreferrer" class="hover:text-zinc-800 dark:hover:text-zinc-200">
                            by broqit
                        </a>
                    </span>
                </div>
            </footer>
        </div>
    </flux:main>

    @fluxScripts
</body>
</html>
