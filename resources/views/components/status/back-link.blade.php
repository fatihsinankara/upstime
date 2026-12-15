@props(['href', 'label'])
<a href="{{ $href }}" {{ $attributes->class('inline-flex items-center gap-1 text-sm text-zinc-500 hover:text-zinc-900 dark:text-zinc-400 dark:hover:text-zinc-100') }}>
    <x-icon name="arrow-left" /> {{ $label }}
</a>
