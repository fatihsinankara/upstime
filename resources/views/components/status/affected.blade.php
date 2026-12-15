{{-- Inline list of affected (public) services. --}}
@props(['monitors', 'label' => true])
@if ($monitors->isNotEmpty())
    <p {{ $attributes->class('flex flex-wrap items-center gap-1.5 text-xs text-zinc-500 dark:text-zinc-400') }}>
        @if ($label)<span>{{ __('status.affected') }}:</span>@endif
        @foreach ($monitors as $monitor)
            <span class="rounded-md bg-zinc-100 px-1.5 py-0.5 font-medium text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300">{{ $monitor->name }}</span>
        @endforeach
    </p>
@endif
