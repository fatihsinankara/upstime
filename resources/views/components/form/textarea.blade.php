@props(['name', 'label' => null, 'value' => null, 'hint' => null, 'rows' => 4])
@php($id = $attributes->get('id', $name))
<div>
    @if ($label)<label for="{{ $id }}" class="label">{{ $label }}</label>@endif
    <textarea name="{{ $name }}" id="{{ $id }}" rows="{{ $rows }}"
        {{ $attributes->except('id')->class(['input', 'border-down!' => $errors->has($name)]) }}>{{ old($name, $value) }}</textarea>
    @if ($hint)<p class="mt-1.5 text-xs text-zinc-500">{{ $hint }}</p>@endif
    <x-form.error :name="$name" />
</div>
