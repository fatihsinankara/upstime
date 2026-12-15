@php
    $editing = $tag->exists;
    $colors = collect(\App\Enums\TagColor::cases())->map(fn ($c) => [
        'value' => $c->value, 'label' => $c->label(), 'swatch' => $c->swatch(), 'pill' => $c->classes(),
    ])->values()->all();
@endphp
<x-admin.layout :title="$editing ? __('admin.tags.edit') : __('admin.tags.add')">
    <x-admin.page-header :title="$editing ? __('admin.tags.edit') : __('admin.tags.add')" :back="route('admin.tags.index')" />

    <form method="POST" action="{{ $editing ? route('admin.tags.update', $tag) : route('admin.tags.store') }}"
        x-data="{ name: @js(old('name', $tag->name)), color: @js(old('color', $tag->color->value)), colors: @js($colors),
            get pill() { return this.colors.find(c => c.value === this.color)?.pill } }"
        class="card max-w-2xl space-y-4 p-5">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div>
            <label for="name" class="label">{{ __('admin.tags.name') }}</label>
            <input type="text" name="name" id="name" x-model="name" maxlength="50" required @class(['input', 'border-down!' => $errors->has('name')])>
            <x-form.error name="name" />
        </div>

        <div>
            <span class="label">{{ __('admin.tags.color') }}</span>
            <input type="hidden" name="color" :value="color">
            <div class="flex flex-wrap gap-2">
                <template x-for="c in colors" :key="c.value">
                    <button type="button" @click="color = c.value" :title="c.label" :aria-label="c.label" :aria-pressed="color === c.value"
                        :class="color === c.value ? 'ring-2 ring-accent ring-offset-2 ring-offset-white dark:ring-offset-zinc-900' : 'hover:scale-110'"
                        class="grid size-7 place-items-center rounded-full transition">
                        <span :class="c.swatch" class="size-full rounded-full"></span>
                    </button>
                </template>
            </div>
            <x-form.error name="color" />
        </div>

        <div>
            <span class="label">{{ __('admin.tags.preview') }}</span>
            <span :class="pill" class="inline-flex items-center rounded-md px-1.5 py-0.5 text-xs leading-4 font-medium ring-1 ring-inset" x-text="name || '{{ __('admin.tags.preview_placeholder') }}'"></span>
        </div>

        <x-form.input name="sort_order" type="number" min="0" :label="__('admin.tags.sort_order')" :value="$tag->sort_order" :hint="__('admin.tags.sort_order_hint')" />

        <div class="flex items-center gap-2 pt-2">
            <button type="submit" class="btn-primary"><x-icon name="check" /> {{ __('admin.common.save') }}</button>
            <a href="{{ route('admin.tags.index') }}" class="btn-ghost">{{ __('admin.common.cancel') }}</a>
        </div>
    </form>
</x-admin.layout>
