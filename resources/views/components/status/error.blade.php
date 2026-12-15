{{-- Friendly error page body. --}}
@props(['code', 'icon' => 'mood-confuzed'])
<x-status.layout :title="__('status.errors.'.$code.'_title')">
    <div class="flex flex-col items-center py-12 text-center sm:py-20">
        <span class="grid size-14 place-items-center rounded-full bg-zinc-100 text-zinc-400 dark:bg-zinc-800">
            <x-icon :name="$icon" class="text-3xl" />
        </span>
        <p class="mt-6 text-sm font-semibold text-accent">{{ $code }}</p>
        <h1 class="mt-1 text-2xl font-semibold tracking-tight">{{ __('status.errors.'.$code.'_title') }}</h1>
        <p class="mt-2 max-w-sm text-sm text-zinc-500 dark:text-zinc-400">{{ __('status.errors.'.$code.'_text') }}</p>
        <a href="{{ route('status.index') }}" class="btn-primary mt-8"><x-icon name="arrow-left" /> {{ __('status.errors.home') }}</a>
    </div>
</x-status.layout>
