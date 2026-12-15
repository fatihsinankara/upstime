@props(['name', 'label' => null, 'type' => 'text', 'value' => null, 'hint' => null])
@php($id = $attributes->get('id', str_replace(['[', ']', '.'], '_', $name)))
<div>
    @if ($label)<label for="{{ $id }}" class="label">{{ $label }}</label>@endif
    <input type="{{ $type }}" name="{{ $name }}" id="{{ $id }}"
        @if ($type !== 'password') value="{{ old(str_replace(['[', ']'], ['.', ''], $name), $value) }}" @endif
        {{ $attributes->except('id')->class(['input', 'border-down!' => $errors->has($name)]) }}>
    @if ($hint)<p class="mt-1.5 text-xs text-zinc-500">{{ $hint }}</p>@endif
    <x-form.error :name="$name" />
</div>
