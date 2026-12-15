{{-- Boolean switch. Always submits 0/1 thanks to the hidden input. --}}
@props(['name', 'label', 'checked' => false, 'hint' => null])
@php($isOn = (bool) old($name, $checked))
<label class="flex cursor-pointer items-start gap-3" x-data="{ on: @js($isOn) }">
    <input type="hidden" name="{{ $name }}" :value="on ? 1 : 0" value="{{ $isOn ? 1 : 0 }}">
    <button type="button" role="switch" :aria-checked="on" @click="on = !on" {{ $attributes }}
        :class="on ? 'bg-accent' : 'bg-zinc-300 dark:bg-zinc-700'"
        class="relative mt-0.5 inline-flex h-5 w-9 shrink-0 rounded-full transition">
        <span :class="on ? 'translate-x-4' : 'translate-x-0.5'" class="mt-0.5 inline-block size-4 rounded-full bg-white shadow transition"></span>
    </button>
    <span>
        <span class="block text-sm font-medium">{{ $label }}</span>
        @if ($hint)<span class="block text-xs text-zinc-500">{{ $hint }}</span>@endif
    </span>
</label>
