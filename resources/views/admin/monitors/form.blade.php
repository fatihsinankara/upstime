@php
    $editing = $monitor->exists;
    $headerRows = old('headers', collect($monitor->headers ?? [])->map(fn ($v, $k) => ['key' => $k, 'value' => $v])->values()->all());
    $tagOptions = $tags->map(fn ($t) => ['id' => $t->id, 'name' => $t->name, 'pill' => $t->color->classes()])->values()->all();
    $selectedTags = array_map('intval', old('tags', $monitor->exists ? $monitor->tags->pluck('id')->all() : []));
    $newTags = array_values(old('new_tags', []));
    $tagColors = collect(\App\Enums\TagColor::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()])->all();
    $types = collect(\App\Enums\MonitorType::cases())->mapWithKeys(fn ($t) => [$t->value => $t->label()]);
@endphp
<x-admin.layout :title="$editing ? __('admin.monitors.edit') : __('admin.monitors.add')">
    <x-admin.page-header :title="$editing ? __('admin.monitors.edit') : __('admin.monitors.add')"
        :back="$editing ? route('admin.monitors.show', $monitor) : route('admin.monitors.index')" />

    <form method="POST" action="{{ $editing ? route('admin.monitors.update', $monitor) : route('admin.monitors.store') }}"
        x-data="{ type: @js(old('type', $monitor->type->value)), headers: @js(array_values($headerRows ?: [])) }" class="max-w-3xl space-y-6">
        @csrf
        @if ($editing) @method('PUT') @endif

        {{-- General --}}
        <section class="card space-y-4 p-5">
            <h2 class="text-sm font-semibold">{{ __('admin.monitors.section_general') }}</h2>

            <div>
                <span class="label">{{ __('admin.monitors.type') }}</span>
                <input type="hidden" name="type" :value="type">
                <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
                    @foreach (\App\Enums\MonitorType::cases() as $case)
                        <button type="button" @click="type = '{{ $case->value }}'"
                            :class="type === '{{ $case->value }}' ? 'border-accent bg-accent/5 text-accent' : 'border-zinc-200 text-zinc-600 hover:bg-zinc-50 dark:border-zinc-700 dark:text-zinc-300 dark:hover:bg-zinc-800'"
                            class="flex items-center gap-2 rounded-lg border px-3 py-2 text-left text-sm transition">
                            <x-icon :name="$case->icon()" class="text-lg" />
                            <span class="truncate">{{ $case->label() }}</span>
                        </button>
                    @endforeach
                </div>
                <x-form.error name="type" />
            </div>

            <x-form.input name="name" :label="__('admin.monitors.name')" :value="$monitor->name" required />
            <x-form.textarea name="description" :label="__('admin.monitors.description')" :value="$monitor->description" rows="2" />

            {{-- Target (shared name, label changes with type) --}}
            <div x-show="type !== 'heartbeat'">
                <label for="target" class="label">
                    <span x-show="type === 'http' || type === 'keyword'">{{ __('admin.monitors.url') }}</span>
                    <span x-cloak x-show="type !== 'http' && type !== 'keyword'">{{ __('admin.monitors.host') }}</span>
                </label>
                <input type="text" name="target" id="target" value="{{ old('target', $monitor->target) }}" @class(['input', 'border-down!' => $errors->has('target')])
                    :placeholder="type === 'http' || type === 'keyword' ? 'https://example.com/health' : 'example.com'">
                <x-form.error name="target" />
            </div>

            <div x-cloak x-show="type === 'tcp'">
                <x-form.input name="port" type="number" min="1" max="65535" :label="__('admin.monitors.port')" :value="$monitor->port" placeholder="443" />
            </div>

            <div x-cloak x-show="type === 'ssl'">
                <x-form.input name="ssl_warn_days" type="number" min="1" max="365" :label="__('admin.monitors.ssl_warn_days')" :value="$monitor->ssl_warn_days" :hint="__('admin.monitors.ssl_warn_days_hint')" />
            </div>

            <div x-cloak x-show="type === 'keyword'" class="grid gap-4 sm:grid-cols-[1fr_12rem]">
                <x-form.input name="keyword" :label="__('admin.monitors.keyword')" :value="$monitor->keyword" />
                <x-form.select name="keyword_mode" :label="__('admin.monitors.keyword_mode')" :value="$monitor->keyword_mode" :options="collect(\App\Enums\KeywordMode::cases())->mapWithKeys(fn ($m) => [$m->value => $m->label()])->all()" />
            </div>

            <div x-cloak x-show="type === 'heartbeat'" class="grid gap-4 sm:grid-cols-2">
                <p class="rounded-lg bg-accent/5 p-3 text-sm text-zinc-600 sm:col-span-2 dark:text-zinc-300">
                    <x-icon name="info-circle" class="text-accent" /> {{ __('admin.monitors.heartbeat_info') }}
                </p>
                <x-form.input name="heartbeat_grace" type="number" min="0" :label="__('admin.monitors.heartbeat_grace')" :value="$monitor->heartbeat_grace" :hint="__('admin.monitors.heartbeat_grace_hint')" />
            </div>
        </section>

        {{-- HTTP options --}}
        <section x-cloak x-show="type === 'http' || type === 'keyword'" class="card space-y-4 p-5">
            <h2 class="text-sm font-semibold">{{ __('admin.monitors.section_http') }}</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-form.select name="method" :label="__('admin.monitors.method')" :value="$monitor->method" :options="array_combine(\App\Http\Requests\Admin\MonitorRequest::METHODS, \App\Http\Requests\Admin\MonitorRequest::METHODS)" />
                <x-form.input name="expected_status" :label="__('admin.monitors.expected_status')" :value="$monitor->expected_status" placeholder="200-299" :hint="__('admin.monitors.expected_status_hint')" />
            </div>

            <div>
                <span class="label">{{ __('admin.monitors.headers') }}</span>
                <div class="space-y-2">
                    <template x-for="(row, i) in headers" :key="i">
                        <div class="flex gap-2">
                            <input type="text" :name="`headers[${i}][key]`" x-model="row.key" placeholder="Authorization" class="input w-2/5">
                            <input type="text" :name="`headers[${i}][value]`" x-model="row.value" placeholder="Bearer …" class="input flex-1">
                            <button type="button" @click="headers.splice(i, 1)" class="btn-ghost px-2 text-down" aria-label="{{ __('admin.common.delete') }}"><x-icon name="x" /></button>
                        </div>
                    </template>
                </div>
                <button type="button" @click="headers.push({ key: '', value: '' })" class="btn-ghost mt-2 -ml-2"><x-icon name="plus" /> {{ __('admin.monitors.add_header') }}</button>
                <x-form.error name="headers" />
                @foreach ($errors->get('headers.*') as $messages)
                    <p class="mt-1.5 text-xs text-down">{{ $messages[0] }}</p>
                @endforeach
            </div>

            <x-form.textarea name="body" :label="__('admin.monitors.body')" :value="$monitor->body" rows="3" :hint="__('admin.monitors.body_hint')" class="font-mono text-xs" />

            <div class="grid gap-4 sm:grid-cols-2">
                <x-form.toggle name="verify_ssl" :label="__('admin.monitors.verify_ssl')" :checked="$monitor->verify_ssl" />
                <x-form.toggle name="follow_redirects" :label="__('admin.monitors.follow_redirects')" :checked="$monitor->follow_redirects" />
            </div>
        </section>

        {{-- Scheduling --}}
        <section class="card space-y-4 p-5">
            <h2 class="text-sm font-semibold">{{ __('admin.monitors.section_schedule') }}</h2>
            <div class="grid gap-4 sm:grid-cols-3">
                <x-form.input name="interval_seconds" type="number" min="30" max="86400" :label="__('admin.monitors.interval')" :value="$monitor->interval_seconds" :hint="__('admin.monitors.interval_hint')" />
                <div x-show="type !== 'heartbeat'">
                    <x-form.input name="timeout" type="number" min="1" max="120" :label="__('admin.monitors.timeout')" :value="$monitor->timeout" :hint="__('admin.monitors.timeout_hint')" />
                </div>
                <div x-show="type !== 'heartbeat'">
                    <x-form.input name="retries" type="number" min="0" max="10" :label="__('admin.monitors.retries')" :value="$monitor->retries" :hint="__('admin.monitors.retries_hint')" />
                </div>
            </div>
        </section>

        {{-- Options --}}
        <section class="card space-y-4 p-5">
            <h2 class="text-sm font-semibold">{{ __('admin.monitors.section_options') }}</h2>
            <x-form.select name="group_id" :label="__('admin.monitors.group')" :value="$monitor->group_id" :options="$groups->pluck('name', 'id')->all()" :placeholder="__('admin.monitors.no_group')" />

            {{-- Tags --}}
            <div x-data="{ options: @js($tagOptions), selected: @js($selectedTags), added: @js($newTags), draft: '', color: 'gray',
                toggle(id) { this.selected = this.selected.includes(id) ? this.selected.filter(i => i !== id) : [...this.selected, id] },
                add() {
                    const name = this.draft.trim();
                    if (!name) return;
                    const lower = name.toLowerCase();
                    const existing = this.options.find(o => o.name.toLowerCase() === lower);
                    if (existing) { if (!this.selected.includes(existing.id)) this.selected.push(existing.id); }
                    else if (!this.added.some(a => a.name.toLowerCase() === lower)) this.added.push({ name, color: this.color });
                    this.draft = '';
                } }">
                <span class="label">{{ __('admin.monitors.tags') }}</span>
                <div class="flex flex-wrap items-center gap-1.5">
                    <template x-for="o in options" :key="o.id">
                        <label class="cursor-pointer">
                            <input type="checkbox" name="tags[]" :value="o.id" :checked="selected.includes(o.id)" @change="toggle(o.id)" class="peer sr-only">
                            <span :class="o.pill" class="inline-flex items-center rounded-md px-2 py-1 text-xs font-medium ring-1 ring-inset transition peer-focus-visible:outline-2 peer-focus-visible:outline-accent"
                                x-bind:style="selected.includes(o.id) ? '' : 'opacity:.45'" x-text="o.name"></span>
                        </label>
                    </template>
                    <template x-for="(t, i) in added" :key="'n' + i">
                        <span class="inline-flex items-center gap-1 rounded-md bg-accent/10 px-2 py-1 text-xs font-medium text-accent ring-1 ring-inset ring-accent/30">
                            <input type="hidden" :name="`new_tags[${i}][name]`" :value="t.name">
                            <input type="hidden" :name="`new_tags[${i}][color]`" :value="t.color">
                            <span x-text="t.name"></span>
                            <button type="button" @click="added.splice(i, 1)" aria-label="{{ __('admin.common.delete') }}"><x-icon name="x" class="text-xs" /></button>
                        </span>
                    </template>
                    <span x-cloak x-show="options.length === 0 && added.length === 0" class="text-xs text-zinc-500">{{ __('admin.monitors.no_tags') }}</span>
                </div>
                <div class="mt-3 flex max-w-md gap-2">
                    <input type="text" x-model="draft" @keydown.enter.prevent="add()" maxlength="50" placeholder="{{ __('admin.monitors.new_tag') }}" class="input">
                    <select x-model="color" class="input w-28 shrink-0" aria-label="{{ __('admin.tags.color') }}">
                        @foreach ($tagColors as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                    <button type="button" @click="add()" class="btn-secondary px-3" aria-label="{{ __('admin.monitors.add_tag') }}" title="{{ __('admin.monitors.add_tag') }}"><x-icon name="plus" /></button>
                </div>
                <p class="mt-1.5 text-xs text-zinc-500">{{ __('admin.monitors.tags_hint') }}</p>
                <x-form.error name="tags" />
                @foreach ($errors->get('tags.*') as $messages)<p class="mt-1.5 text-xs text-down">{{ $messages[0] }}</p>@endforeach
                @foreach ($errors->get('new_tags.*') as $messages)<p class="mt-1.5 text-xs text-down">{{ $messages[0] }}</p>@endforeach
            </div>
            <x-form.toggle name="is_active" :label="__('admin.monitors.is_active')" :hint="__('admin.monitors.is_active_hint')" :checked="$monitor->is_active" />
            <x-form.toggle name="is_public" :label="__('admin.monitors.is_public')" :hint="__('admin.monitors.is_public_hint')" :checked="$monitor->is_public" />
            <x-form.toggle name="notify" :label="__('admin.monitors.notify')" :hint="__('admin.monitors.notify_hint')" :checked="$monitor->notify" />
        </section>

        <div class="flex items-center gap-2">
            <button type="submit" class="btn-primary"><x-icon name="check" /> {{ __('admin.common.save') }}</button>
            <a href="{{ $editing ? route('admin.monitors.show', $monitor) : route('admin.monitors.index') }}" class="btn-ghost">{{ __('admin.common.cancel') }}</a>
        </div>
    </form>
</x-admin.layout>
