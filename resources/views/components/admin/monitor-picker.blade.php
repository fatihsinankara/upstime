{{-- Checkbox list of monitors. $monitors: [id => name]; $selected: array of ids. Submits monitors[]. --}}
@props(['monitors', 'selected' => [], 'name' => 'monitors', 'label' => null])
@php($selected = collect(old($name, $selected))->map(fn ($v) => (int) $v)->all())
<div>
    @if ($label)<span class="label">{{ $label }}</span>@endif
    @if ($monitors->isEmpty())
        <p class="rounded-lg border border-dashed border-zinc-300 px-3 py-4 text-sm text-zinc-500 dark:border-zinc-700">{{ __('admin.common.no_monitors_yet') }}</p>
    @else
        <div class="max-h-56 space-y-0.5 overflow-y-auto rounded-lg border border-zinc-300 p-1.5 dark:border-zinc-700">
            @foreach ($monitors as $id => $monitorName)
                <label class="flex cursor-pointer items-center gap-2.5 rounded-md px-2 py-1.5 text-sm hover:bg-zinc-100 dark:hover:bg-zinc-800">
                    <input type="checkbox" name="{{ $name }}[]" value="{{ $id }}" @checked(in_array($id, $selected, true))
                        class="size-4 rounded border-zinc-300 text-accent focus:ring-accent/30 dark:border-zinc-600 dark:bg-zinc-900">
                    {{ $monitorName }}
                </label>
            @endforeach
        </div>
    @endif
    <x-form.error :name="$name" />
</div>
