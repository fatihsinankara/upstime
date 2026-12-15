@props(['title' => null])
@php
    $nav = [
        ['admin.dashboard', 'layout-dashboard', 'dashboard', 'admin.dashboard'],
        ['admin.monitors.index', 'activity', 'monitors', 'admin.monitors.*'],
        ['admin.groups.index', 'folders', 'groups', 'admin.groups.*'],
        ['admin.tags.index', 'tags', 'tags', 'admin.tags.*'],
        ['admin.incidents.index', 'alert-triangle', 'incidents', 'admin.incidents.*'],
        ['admin.maintenances.index', 'tool', 'maintenances', 'admin.maintenances.*'],
        ['admin.channels.index', 'bell', 'channels', 'admin.channels.*'],
        ['admin.settings.edit', 'settings', 'settings', 'admin.settings.*'],
        ['admin.users.index', 'users', 'users', 'admin.users.*'],
    ];
@endphp
<x-layouts.base :title="$title">
    <div x-data="{ sidebar: false }" @keydown.escape.window="sidebar = false" class="min-h-screen lg:pl-60">
        {{-- Mobile backdrop --}}
        <div x-cloak x-show="sidebar" x-transition.opacity @click="sidebar = false" class="fixed inset-0 z-30 bg-zinc-950/50 lg:hidden"></div>

        {{-- Sidebar --}}
        <aside :class="{ 'translate-x-0!': sidebar }"
            class="fixed inset-y-0 left-0 z-40 flex w-60 -translate-x-full flex-col border-r border-zinc-200 bg-white transition-transform duration-200 lg:translate-x-0 dark:border-zinc-800 dark:bg-zinc-900">
            <div class="flex h-14 items-center justify-between px-5">
                <a href="{{ route('admin.dashboard') }}"><x-logo /></a>
                <button type="button" @click="sidebar = false" class="btn-ghost px-2 lg:hidden" aria-label="{{ __('admin.nav.close') }}"><x-icon name="x" class="text-lg" /></button>
            </div>
            <nav class="flex-1 space-y-0.5 overflow-y-auto px-3 py-2">
                @foreach ($nav as [$route, $icon, $label, $pattern])
                    <a href="{{ route($route) }}" @class([
                        'flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm font-medium transition',
                        'bg-accent/10 text-accent' => request()->routeIs($pattern),
                        'text-zinc-600 hover:bg-zinc-100 hover:text-zinc-900 dark:text-zinc-400 dark:hover:bg-zinc-800 dark:hover:text-zinc-100' => ! request()->routeIs($pattern),
                    ])>
                        <x-icon :name="$icon" class="text-lg" />
                        {{ __('admin.nav.'.$label) }}
                    </a>
                @endforeach
            </nav>
            <div class="border-t border-zinc-200 p-3 text-xs text-zinc-400 dark:border-zinc-800">
                Ups!time
            </div>
        </aside>

        {{-- Top bar --}}
        <header class="sticky top-0 z-20 flex h-14 items-center gap-2 border-b border-zinc-200 bg-white/80 px-4 backdrop-blur sm:px-6 dark:border-zinc-800 dark:bg-zinc-900/80">
            <button type="button" @click="sidebar = true" class="btn-ghost px-2 lg:hidden" aria-label="{{ __('admin.nav.open') }}"><x-icon name="menu-2" class="text-xl" /></button>
            <div class="flex-1"></div>
            <a href="{{ url('/') }}" target="_blank" rel="noopener" class="btn-ghost">
                <x-icon name="external-link" class="text-base" />
                <span class="hidden sm:inline">{{ __('admin.nav.view_status_page') }}</span>
            </a>
            <x-locale-switcher />
            <x-theme-toggle />
            <div x-data="{ open: false }" class="relative">
                <button type="button" @click="open = !open" @click.outside="open = false" class="btn-ghost gap-2 px-2">
                    <span class="grid size-7 place-items-center rounded-full bg-accent/10 text-xs font-semibold text-accent">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                    <span class="hidden max-w-32 truncate sm:inline">{{ auth()->user()->name }}</span>
                    <x-icon name="chevron-down" class="text-sm" />
                </button>
                <div x-cloak x-show="open" x-transition.opacity class="card absolute right-0 z-30 mt-1 w-56 p-1 shadow-lg">
                    <div class="px-2.5 py-2">
                        <p class="truncate text-sm font-medium">{{ auth()->user()->name }}</p>
                        <p class="truncate text-xs text-zinc-500">{{ auth()->user()->email }}</p>
                    </div>
                    <div class="my-1 border-t border-zinc-200 dark:border-zinc-800"></div>
                    <a href="{{ route('admin.profile.edit') }}" class="flex items-center gap-2 rounded-md px-2.5 py-1.5 text-sm hover:bg-zinc-100 dark:hover:bg-zinc-800">
                        <x-icon name="user-circle" class="text-base" /> {{ __('admin.nav.profile') }}
                    </a>
                    <form method="POST" action="{{ route('admin.logout') }}">
                        @csrf
                        <button type="submit" class="flex w-full items-center gap-2 rounded-md px-2.5 py-1.5 text-left text-sm hover:bg-zinc-100 dark:hover:bg-zinc-800">
                            <x-icon name="logout" class="text-base" /> {{ __('admin.nav.logout') }}
                        </button>
                    </form>
                </div>
            </div>
        </header>

        <main class="mx-auto max-w-6xl px-4 py-6 sm:px-6 lg:px-8">
            <x-flash />
            {{ $slot }}
        </main>
    </div>
</x-layouts.base>
