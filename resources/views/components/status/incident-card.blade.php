{{-- Active incident summary card. --}}
@props(['incident'])
@use('App\Services\StatusPage\Format')
@use('App\Services\StatusPage\Tone')
@php
    $latest = $incident->updates->first();
@endphp
<article {{ $attributes->class(['relative overflow-hidden rounded-xl border p-5 pl-6 before:absolute before:inset-y-0 before:left-0 before:w-1', Tone::surface($incident->impact->color()), Tone::stripe($incident->impact->color())]) }}>
    <div class="flex flex-wrap items-center gap-2">
        <x-badge :color="$incident->status->color()" :icon="$incident->status->icon()">{{ $incident->status->label() }}</x-badge>
        @if ($incident->impact !== \App\Enums\IncidentImpact::None)
            <x-badge :color="$incident->impact->color()">{{ __('status.impact', ['impact' => $incident->impact->label()]) }}</x-badge>
        @endif
    </div>
    <h3 class="mt-2 font-semibold">
        <a href="{{ route('status.incidents.show', $incident) }}" class="hover:underline focus:outline-none focus-visible:underline">{{ $incident->title }}</a>
    </h3>
    @if ($latest)
        <p class="mt-1.5 line-clamp-3 text-sm whitespace-pre-line text-zinc-700 dark:text-zinc-300">{{ $latest->message }}</p>
        <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">
            <time datetime="{{ $latest->created_at->toIso8601String() }}" title="{{ Format::dateTime($latest->created_at) }}">{{ __('status.last_update', ['time' => $latest->created_at->diffForHumans()]) }}</time>
        </p>
    @endif
    <div class="mt-3 flex flex-wrap items-center justify-between gap-2">
        <p class="text-xs text-zinc-500 dark:text-zinc-400">
            <time datetime="{{ $incident->started_at->toIso8601String() }}">{{ __('status.started', ['time' => Format::dateTime($incident->started_at)]) }}</time>
            · {{ __('status.ongoing_for', ['duration' => Format::between($incident->started_at)]) }}
        </p>
        <a href="{{ route('status.incidents.show', $incident) }}" class="inline-flex items-center gap-1 text-xs font-medium text-accent hover:underline">
            {{ __('status.view_details') }} <x-icon name="arrow-right" />
        </a>
    </div>
    <x-status.affected :monitors="$incident->monitors" class="mt-3" />
</article>
