{{-- Drag handle for an item inside x-data="sortable(url)". Focusable: ArrowUp / ArrowDown move the item. --}}
<button type="button" data-sortable-handle
    {{ $attributes->merge(['class' => 'grid size-7 shrink-0 cursor-grab touch-none place-items-center rounded-md text-zinc-400 hover:bg-zinc-100 hover:text-zinc-700 focus:outline-none focus-visible:ring-2 focus-visible:ring-accent/40 active:cursor-grabbing dark:hover:bg-zinc-800 dark:hover:text-zinc-200']) }}
    title="{{ __('admin.common.drag_to_reorder') }}" aria-label="{{ __('admin.common.drag_to_reorder') }}">
    <x-icon name="grip-vertical" class="text-base" />
</button>
