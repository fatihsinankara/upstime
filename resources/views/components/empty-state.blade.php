@props(['icon' => 'mood-empty', 'title', 'description' => null])
<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center px-6 py-12 text-center']) }}>
    <div class="mb-3 grid size-12 place-items-center rounded-full bg-zinc-100 text-zinc-400 dark:bg-zinc-800">
        <x-icon :name="$icon" class="text-2xl" />
    </div>
    <p class="font-medium">{{ $title }}</p>
    @if ($description)<p class="mt-1 max-w-sm text-sm text-zinc-500">{{ $description }}</p>@endif
    @if (! $slot->isEmpty())<div class="mt-4">{{ $slot }}</div>@endif
</div>
