@use('App\Services\StatusPage\Format')
<x-status.layout :title="$incident->title">
    <x-status.back-link :href="route('status.incidents.index')" :label="__('status.back_history')" />

    <header class="mt-4">
        <div class="flex flex-wrap items-center gap-2">
            <x-badge :color="$incident->status->color()" :icon="$incident->status->icon()">{{ $incident->status->label() }}</x-badge>
            @if ($incident->impact !== \App\Enums\IncidentImpact::None)
                <x-badge :color="$incident->impact->color()">{{ __('status.impact', ['impact' => $incident->impact->label()]) }}</x-badge>
            @endif
        </div>
        <h1 class="mt-3 text-2xl font-semibold tracking-tight">{{ $incident->title }}</h1>
    </header>

    <dl class="card mt-6 grid grid-cols-1 divide-y divide-zinc-100 sm:grid-cols-3 sm:divide-x sm:divide-y-0 dark:divide-zinc-800">
        <div class="px-4 py-3 sm:px-5">
            <dt class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('status.started_at') }}</dt>
            <dd class="mt-0.5 text-sm font-medium"><time datetime="{{ $incident->started_at->toIso8601String() }}">{{ Format::dateTime($incident->started_at) }}</time></dd>
        </div>
        <div class="px-4 py-3 sm:px-5">
            <dt class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('status.resolved_at') }}</dt>
            <dd class="mt-0.5 text-sm font-medium">
                @if ($incident->resolved_at)
                    <time datetime="{{ $incident->resolved_at->toIso8601String() }}">{{ Format::dateTime($incident->resolved_at) }}</time>
                @else
                    —
                @endif
            </dd>
        </div>
        <div class="px-4 py-3 sm:px-5">
            <dt class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('status.duration') }}</dt>
            <dd class="mt-0.5 text-sm font-medium">
                {{ $incident->resolved_at ? Format::between($incident->started_at, $incident->resolved_at) : __('status.ongoing_for', ['duration' => Format::between($incident->started_at)]) }}
            </dd>
        </div>
    </dl>

    <section class="mt-6" aria-labelledby="affected-heading">
        <h2 id="affected-heading" class="mb-2 text-sm font-semibold text-zinc-700 dark:text-zinc-300">{{ __('status.affected_services') }}</h2>
        @if ($incident->monitors->isNotEmpty())
            <x-status.affected :monitors="$incident->monitors" :label="false" class="text-sm" />
        @else
            <p class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('status.no_affected_services') }}</p>
        @endif
    </section>

    <section class="mt-10" aria-labelledby="updates-heading">
        <h2 id="updates-heading" class="mb-4 text-sm font-semibold text-zinc-700 dark:text-zinc-300">{{ __('status.updates') }}</h2>
        @if ($incident->updates->isNotEmpty())
            <ol class="relative space-y-6 border-l border-zinc-200 pl-6 dark:border-zinc-800">
                @foreach ($incident->updates as $update)
                    <li class="relative">
                        <span @class(['absolute top-1 -left-[29px] size-2.5 rounded-full ring-4 ring-zinc-50 dark:ring-zinc-950', \App\Services\StatusPage\Tone::bg($update->status->color())]) aria-hidden="true"></span>
                        <div class="flex flex-wrap items-center gap-2">
                            <x-badge :color="$update->status->color()">{{ $update->status->label() }}</x-badge>
                            <time class="text-xs text-zinc-500 dark:text-zinc-400" datetime="{{ $update->created_at->toIso8601String() }}" title="{{ $update->created_at->diffForHumans() }}">{{ Format::dateTime($update->created_at) }}</time>
                        </div>
                        <p class="mt-2 text-sm leading-relaxed whitespace-pre-line text-zinc-700 dark:text-zinc-300">{{ $update->message }}</p>
                    </li>
                @endforeach
            </ol>
        @else
            <p class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('status.no_updates') }}</p>
        @endif
    </section>
</x-status.layout>
