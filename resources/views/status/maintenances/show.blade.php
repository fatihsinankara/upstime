@use('App\Services\StatusPage\Format')
@php($status = $maintenance->status())
<x-status.layout :title="$maintenance->title">
    <x-status.back-link :href="route('status.index')" :label="__('status.back_home')" />

    <header class="mt-4">
        <x-badge :color="$status->color()" icon="tool">{{ $status->label() }}</x-badge>
        <h1 class="mt-3 text-2xl font-semibold tracking-tight">{{ $maintenance->title }}</h1>
    </header>

    <dl class="card mt-6 grid grid-cols-1 divide-y divide-zinc-100 sm:grid-cols-2 sm:divide-x sm:divide-y-0 dark:divide-zinc-800">
        <div class="px-4 py-3 sm:px-5">
            <dt class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('status.window') }}</dt>
            <dd class="mt-0.5 text-sm font-medium">
                <time datetime="{{ $maintenance->starts_at->toIso8601String() }}">{{ Format::window($maintenance->starts_at, $maintenance->ends_at) }}</time>
            </dd>
        </div>
        <div class="px-4 py-3 sm:px-5">
            <dt class="text-xs text-zinc-500 dark:text-zinc-400">{{ __('status.duration') }}</dt>
            <dd class="mt-0.5 text-sm font-medium">{{ Format::between($maintenance->starts_at, $maintenance->ends_at) }}</dd>
        </div>
    </dl>

    @if ($maintenance->description)
        <section class="mt-6" aria-labelledby="details-heading">
            <h2 id="details-heading" class="mb-2 text-sm font-semibold text-zinc-700 dark:text-zinc-300">{{ __('status.description') }}</h2>
            <p class="text-sm leading-relaxed whitespace-pre-line text-zinc-700 dark:text-zinc-300">{{ $maintenance->description }}</p>
        </section>
    @endif

    <section class="mt-6" aria-labelledby="affected-heading">
        <h2 id="affected-heading" class="mb-2 text-sm font-semibold text-zinc-700 dark:text-zinc-300">{{ __('status.affected_services') }}</h2>
        @if ($maintenance->monitors->isNotEmpty())
            <x-status.affected :monitors="$maintenance->monitors" :label="false" class="text-sm" />
        @else
            <p class="text-sm text-zinc-500 dark:text-zinc-400">{{ __('status.no_affected_services') }}</p>
        @endif
    </section>
</x-status.layout>
