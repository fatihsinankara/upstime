@props(['title', 'description' => null, 'back' => null])
<div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
    <div class="min-w-0">
        @if ($back)
            <a href="{{ $back }}" class="mb-1 inline-flex items-center gap-1 text-xs text-zinc-500 hover:text-zinc-900 dark:hover:text-zinc-100">
                <x-icon name="arrow-left" /> {{ __('admin.common.back') }}
            </a>
        @endif
        <h1 class="truncate text-xl font-semibold tracking-tight">{{ $title }}</h1>
        @if ($description)<p class="mt-1 text-sm text-zinc-500">{{ $description }}</p>@endif
    </div>
    @isset($actions)
        <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
    @endisset
</div>
