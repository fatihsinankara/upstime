{{-- Public status page shell: slim header, centered content, footer. --}}
@props(['title' => null])
@php
    $supportUrl = \App\Models\Setting::get('support_url');
    $footerText = \App\Models\Setting::get('footer_text');
    $description = \App\Models\Setting::get('site_description');
    $signatureLight = config('upstime.branding.footer_signature');
    $signatureDark = config('upstime.branding.footer_signature_dark');
    $signatureUrl = config('upstime.branding.footer_signature_url');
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
        <div class="mx-auto grid max-w-3xl grid-cols-1 items-center justify-items-center gap-3 px-4 py-6 text-xs text-zinc-500 sm:grid-cols-[1fr_auto_1fr] sm:px-6 dark:text-zinc-400">
            <p class="sm:justify-self-start">{{ $footerText ?: '© '.now()->year.' '.\App\Models\Setting::get('site_name') }}</p>

            @if ($signatureLight || $signatureDark)
                @if ($signatureUrl)<a href="{{ $signatureUrl }}" target="_blank" rel="noopener" class="rounded-md opacity-80 transition hover:opacity-100 focus:outline-none focus-visible:ring-2 focus-visible:ring-accent/40">@else<span class="opacity-80">@endif
                    <img src="{{ $signatureLight ?: $signatureDark }}" alt="FSK Labs" loading="lazy" class="h-6 w-auto dark:hidden">
                    <img src="{{ $signatureDark ?: $signatureLight }}" alt="FSK Labs" loading="lazy" class="hidden h-6 w-auto dark:block">
                @if ($signatureUrl)</a>@else</span>@endif
            @else
                <span class="hidden sm:block"></span>
            @endif

            <p class="sm:justify-self-end">
                {!! __('common.powered_by', ['app' => '<a href="https://github.com/fatihsinankara/upstime" class="font-medium text-zinc-700 hover:text-accent dark:text-zinc-300" rel="noopener" target="_blank">Ups<span class="text-accent">!</span>time</a>']) !!}
            </p>
        </div>
    </footer>
</x-layouts.base>
