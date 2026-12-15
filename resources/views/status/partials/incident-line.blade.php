{{-- Compact incident entry used in the past incidents & history lists. --}}
@use('App\Services\StatusPage\Format')
@use('App\Services\StatusPage\Tone')
<div class="mt-2.5 flex items-start gap-2.5">
    <span @class(['mt-1.5 size-2 shrink-0 rounded-full', Tone::bg($incident->isResolved() ? 'muted' : $incident->impact->color())]) aria-hidden="true"></span>
    <div class="min-w-0 flex-1">
        <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
            <a href="{{ route('status.incidents.show', $incident) }}" class="text-sm font-medium hover:text-accent hover:underline">{{ $incident->title }}</a>
            <x-badge :color="$incident->status->color()">{{ $incident->status->label() }}</x-badge>
        </div>
        @if ($incident->updates->first())
            <p class="mt-0.5 line-clamp-2 text-sm text-zinc-600 dark:text-zinc-400">{{ $incident->updates->first()->message }}</p>
        @endif
        <p class="mt-1 text-xs text-zinc-500 dark:text-zinc-400">
            {{ Format::dateTime($incident->started_at) }}
            ·
            @if ($incident->resolved_at)
                {{ __('status.lasted', ['duration' => Format::between($incident->started_at, $incident->resolved_at)]) }}
            @else
                {{ __('status.ongoing_for', ['duration' => Format::between($incident->started_at)]) }}
            @endif
            @if ($incident->impact !== \App\Enums\IncidentImpact::None)
                · {{ __('status.impact', ['impact' => $incident->impact->label()]) }}
            @endif
        </p>
        <x-status.affected :monitors="$incident->monitors" class="mt-1.5" />
    </div>
</div>
