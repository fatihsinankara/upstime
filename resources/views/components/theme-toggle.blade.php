<button type="button" x-data @click="$store.theme.toggle()" {{ $attributes->merge(['class' => 'btn-ghost px-2.5']) }} aria-label="{{ __('common.toggle_theme') }}">
    <x-icon name="moon" class="text-lg dark:hidden" />
    <x-icon name="sun" class="hidden text-lg dark:inline" />
</button>
