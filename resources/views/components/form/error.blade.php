@props(['name'])
@error($name)
    <p {{ $attributes->merge(['class' => 'mt-1.5 text-xs text-down']) }}>{{ $message }}</p>
@enderror
