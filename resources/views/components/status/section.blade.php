{{-- Titled page section. --}}
@props(['title', 'icon' => null, 'id' => null])
<section {{ $attributes->class('mt-10') }} @if ($id) aria-labelledby="{{ $id }}" @endif>
    <div class="mb-3 flex items-center justify-between gap-3">
        <h2 @if ($id) id="{{ $id }}" @endif class="flex items-center gap-2 text-sm font-semibold text-zinc-700 dark:text-zinc-300">
            @if ($icon)<x-icon :name="$icon" class="text-base text-zinc-400" />@endif
            {{ $title }}
        </h2>
        {{ $action ?? '' }}
    </div>
    {{ $slot }}
</section>
