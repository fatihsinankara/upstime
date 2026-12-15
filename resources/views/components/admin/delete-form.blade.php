{{-- Small DELETE button with a native confirm. --}}
@props(['action', 'confirm' => null, 'label' => null, 'icon' => 'trash', 'iconOnly' => false])
<form method="POST" action="{{ $action }}" onsubmit="return confirm(@js($confirm ?? __('admin.common.confirm_delete')))" class="inline">
    @csrf
    @method('DELETE')
    <button type="submit" {{ $attributes->merge(['class' => 'btn-ghost text-down hover:bg-down/10! dark:text-down']) }} @if ($iconOnly) title="{{ $label ?? __('admin.common.delete') }}" @endif aria-label="{{ $label ?? __('admin.common.delete') }}">
        <x-icon :name="$icon" class="text-base" />
        @unless ($iconOnly){{ $label ?? __('admin.common.delete') }}@endunless
    </button>
</form>
