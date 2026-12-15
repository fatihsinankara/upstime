{{-- Monitor tag pill. Accepts a Tag model. --}}
@props(['tag'])
<span {{ $attributes->class(['inline-flex items-center rounded-md px-1.5 py-0.5 text-[11px] leading-4 font-medium ring-1 ring-inset', $tag->color->classes()]) }}>{{ $tag->name }}</span>
