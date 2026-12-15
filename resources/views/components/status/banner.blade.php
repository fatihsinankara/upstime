{{-- Overall status banner. --}}
@props(['overall', 'updatedAt'])
@php($color = $overall->color())
<section {{ $attributes->class(['flex items-center gap-4 rounded-2xl border p-5 sm:p-6', \App\Services\StatusPage\Tone::surface($color)]) }} aria-live="polite">
    <span @class(['grid size-11 shrink-0 place-items-center rounded-full text-white', \App\Services\StatusPage\Tone::bg($color)])>
        <x-icon :name="$overall->icon()" class="text-2xl" />
    </span>
    <div class="min-w-0 flex-1">
        <h1 class="text-lg font-semibold tracking-tight sm:text-xl">{{ $overall->label() }}</h1>
        <p class="mt-0.5 text-sm text-zinc-600 dark:text-zinc-400">{{ $overall->description() }}</p>
    </div>
    <p class="hidden shrink-0 text-right text-xs text-zinc-500 sm:block dark:text-zinc-400">
        <time datetime="{{ $updatedAt->toIso8601String() }}" title="{{ \App\Services\StatusPage\Format::dateTime($updatedAt) }}">
            {{ __('status.last_updated', ['time' => $updatedAt->diffForHumans()]) }}
        </time>
    </p>
</section>
<p class="mt-2 text-xs text-zinc-500 sm:hidden dark:text-zinc-400">
    <time datetime="{{ $updatedAt->toIso8601String() }}">{{ __('status.last_updated', ['time' => $updatedAt->diffForHumans()]) }}</time>
</p>
