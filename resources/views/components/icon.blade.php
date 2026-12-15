@props(['name'])
<i {{ $attributes->merge(['class' => 'ti ti-'.$name]) }} aria-hidden="true"></i>
