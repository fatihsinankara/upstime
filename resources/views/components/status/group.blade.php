{{-- Collapsible group of monitors with its aggregate status. --}}
@props(['block'])
@use('App\Services\StatusPage\Tone')
@php
    $key = $block->key();
    $status = $block->status();
    $collapsed = $block->collapsedByDefault();
@endphp
<section {{ $attributes->class('card') }}
    x-data="{ open: (sessionStorage.getItem('ups-group-{{ $key }}') ?? '{{ $collapsed ? '0' : '1' }}') === '1' }"
    x-init="$watch('open', value => sessionStorage.setItem('ups-group-{{ $key }}', value ? '1' : '0'))">
    <h3>
        <button type="button" @click="open = !open" x-bind:aria-expanded="open.toString()" aria-controls="group-{{ $key }}"
            class="flex w-full items-center gap-3 rounded-xl px-4 py-3.5 text-left focus:outline-none focus-visible:ring-2 focus-visible:ring-accent/40 sm:px-5">
            <x-icon name="chevron-right" class="text-zinc-400 transition-transform duration-150" x-bind:class="open && 'rotate-90'" />
            <span class="min-w-0 flex-1">
                <span class="block truncate font-semibold">{{ $block->name() }}</span>
                @if ($block->group?->description)
                    <span class="block truncate text-xs font-normal text-zinc-500 dark:text-zinc-400">{{ $block->group->description }}</span>
                @endif
            </span>
            <span class="hidden text-xs text-zinc-500 sm:inline dark:text-zinc-400">{{ trans_choice('status.service_count', count($block->rows)) }}</span>
            <span class="flex items-center gap-2">
                <span @class(['text-xs font-medium', Tone::text($status->color())])>{{ $status->label() }}</span>
                <x-status-dot :status="$status" />
            </span>
        </button>
    </h3>
    <ul id="group-{{ $key }}" x-show="open" @if ($collapsed) x-cloak @endif class="divide-y divide-zinc-100 border-t border-zinc-100 dark:divide-zinc-800 dark:border-zinc-800">
        @foreach ($block->rows as $row)
            <x-status.monitor-row :row="$row" />
        @endforeach
    </ul>
</section>
