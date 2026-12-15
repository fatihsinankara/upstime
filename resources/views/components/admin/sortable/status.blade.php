{{-- Small save indicator; place inside the element that has x-data="sortable(url)" or pass a parent scope. --}}
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1 text-xs']) }} aria-live="polite">
    <span x-cloak x-show="status === 'saving'" class="text-zinc-500"><x-icon name="loader-2" class="animate-spin" /> {{ __('admin.common.order_saving') }}</span>
    <span x-cloak x-show="status === 'saved'" x-transition.opacity class="text-up"><x-icon name="check" /> {{ __('admin.common.order_saved') }}</span>
    <span x-cloak x-show="status === 'error'" class="text-down"><x-icon name="alert-circle" /> {{ __('admin.common.order_error') }}</span>
</span>
