{{-- options: [value => label]. Enum values are normalized via ->value. --}}
@props(['name', 'label' => null, 'options' => [], 'value' => null, 'placeholder' => null, 'hint' => null])
@php($id = $attributes->get('id', $name))
@php($selected = old($name, $value instanceof \BackedEnum ? $value->value : $value))
<div>
    @if ($label)<label for="{{ $id }}" class="label">{{ $label }}</label>@endif
    <select name="{{ $name }}" id="{{ $id }}" {{ $attributes->except('id')->class(['input', 'border-down!' => $errors->has($name)]) }}>
        @if ($placeholder)<option value="">{{ $placeholder }}</option>@endif
        @foreach ($options as $optionValue => $optionLabel)
            <option value="{{ $optionValue }}" @selected((string) $selected === (string) $optionValue)>{{ $optionLabel }}</option>
        @endforeach
    </select>
    @if ($hint)<p class="mt-1.5 text-xs text-zinc-500">{{ $hint }}</p>@endif
    <x-form.error :name="$name" />
</div>
