{{-- Public status page shell: slim header, centered content, footer. --}}
@props(['title' => null])
@php
    $supportUrl = \App\Models\Setting::get('support_url');
    $footerText = \App\Models\Setting::get('footer_text');
    $description = \App\Models\Setting::get('site_description');
    $signatureLight = config('upstime.branding.footer_signature');
    $signatureDark = config('upstime.branding.footer_signature_dark');
@endphp
<x-layouts.base :title="$title" body-class="flex min-h-screen flex-col">
    <x-slot:head>
        @if ($description)
            <meta name="description" content="{{ $description }}">
        @endif
        @include('status.partials.scripts')
    </x-slot:head>

    <a href="#main" class="sr-only rounded-md bg-accent px-3 py-2 text-sm text-white focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50">
        {{ __('status.skip_to_content') }}
    </a>

    <header class="border-b border-zinc-200/70 bg-white/80 backdrop-blur dark:border-zinc-800/70 dark:bg-zinc-950/80">
        <div class="mx-auto flex h-16 max-w-3xl items-center justify-between gap-4 px-4 sm:px-6">
            <a href="{{ route('status.index') }}" class="rounded-md focus:outline-none focus-visible:ring-2 focus-visible:ring-accent/40">
                <x-logo />
            </a>
            <nav class="flex items-center gap-0.5" aria-label="{{ __('status.main_navigation') }}">
                @if ($supportUrl)
                    <a href="{{ $supportUrl }}" class="btn-ghost px-2.5" rel="noopener" target="_blank">
                        <x-icon name="lifebuoy" class="text-lg" />
                        <span class="hidden sm:inline">{{ __('status.support') }}</span>
                    </a>
                @endif
                <x-locale-switcher />
                <x-theme-toggle />
            </nav>
        </div>
    </header>

    <main id="main" class="mx-auto w-full max-w-3xl flex-1 px-4 py-8 sm:px-6 sm:py-12">
        {{ $slot }}
    </main>

    <footer class="border-t border-zinc-200/70 dark:border-zinc-800/70">
        @if ($signatureLight || $signatureDark)
            <div class="mx-auto flex max-w-3xl justify-center px-4 pt-6 sm:px-6">
                <img src="{{ $signatureLight ?: $signatureDark }}" alt="FSK Labs" loading="lazy" class="h-6 w-auto opacity-80 dark:hidden">
                <img src="{{ $signatureDark ?: $signatureLight }}" alt="FSK Labs" loading="lazy" class="hidden h-6 w-auto opacity-80 dark:block">
            </div>
        @endif
        <div @class([
            'mx-auto flex max-w-3xl flex-col items-center justify-between gap-2 px-4 pb-6 text-xs text-zinc-500 sm:flex-row sm:px-6 dark:text-zinc-400',
            'pt-3' => $signatureLight || $signatureDark,
            'pt-6' => ! ($signatureLight || $signatureDark),
        ])>
            <p>{{ $footerText ?: '© '.now()->year.' '.\App\Models\Setting::get('site_name') }}</p>
            <p>
                {!! __('common.powered_by', ['app' => '<a href="https://github.com/fatihsinankara/upstime" class="font-medium text-zinc-700 hover:text-accent dark:text-zinc-300" rel="noopener" target="_blank">Ups<span class="text-accent">!</span>time</a>']) !!}
            </p>
        </div>
    </footer>
</x-layouts.base>
