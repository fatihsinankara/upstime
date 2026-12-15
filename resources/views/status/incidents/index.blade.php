<x-status.layout :title="__('status.incident_history')">
    <x-status.back-link :href="route('status.index')" :label="__('status.back_home')" />

    <header class="mt-4">
        <h1 class="text-2xl font-semibold tracking-tight">{{ __('status.incident_history') }}</h1>
        <p class="mt-1 text-sm text-zinc-500 dark:text-zinc-400">{{ __('status.history_intro') }}</p>
    </header>

    <div class="mt-8 space-y-8">
        @foreach ($months as $month)
            <section aria-labelledby="month-{{ $month['month']->format('Y-m') }}">
                <h2 id="month-{{ $month['month']->format('Y-m') }}" class="mb-3 text-sm font-semibold text-zinc-700 dark:text-zinc-300">
                    {{ $month['month']->translatedFormat('F Y') }}
                </h2>
                <div class="card divide-y divide-zinc-100 dark:divide-zinc-800">
                    @forelse ($month['incidents'] as $incident)
                        <div class="px-4 pt-1.5 pb-4 sm:px-5">
                            @include('status.partials.incident-line', ['incident' => $incident])
                        </div>
                    @empty
                        <p class="px-4 py-4 text-sm text-zinc-500 sm:px-5 dark:text-zinc-400">{{ __('status.no_incidents_month') }}</p>
                    @endforelse
                </div>
            </section>
        @endforeach
    </div>

    <nav class="mt-8 flex items-center justify-between" aria-label="{{ __('status.incident_history') }}">
        @if ($page > 1)
            <a href="{{ route('status.incidents.index', $page > 2 ? ['page' => $page - 1] : []) }}" class="btn-secondary" rel="prev">
                <x-icon name="arrow-left" /> {{ __('status.newer') }}
            </a>
        @else
            <span></span>
        @endif
        @if ($has_older)
            <a href="{{ route('status.incidents.index', ['page' => $page + 1]) }}" class="btn-secondary" rel="next">
                {{ __('status.older') }} <x-icon name="arrow-right" />
            </a>
        @endif
    </nav>
</x-status.layout>
