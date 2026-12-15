import '@tabler/icons-webfont/dist/tabler-icons.min.css';
import Alpine from 'alpinejs';

/*
 | Theme: "light" | "dark" | "system" (stored in localStorage).
 | The initial class is applied inline in <head> to avoid a flash.
 */
Alpine.store('theme', {
    mode: localStorage.getItem('theme') || 'system',

    get isDark() {
        return document.documentElement.classList.contains('dark');
    },

    apply() {
        const dark =
            this.mode === 'dark' ||
            (this.mode === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
        document.documentElement.classList.toggle('dark', dark);
    },

    toggle() {
        this.mode = this.isDark ? 'light' : 'dark';
        localStorage.setItem('theme', this.mode);
        this.apply();
    },
});

window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', () => Alpine.store('theme').apply());

/*
 | Drag & drop ordering (no dependencies).
 | <div x-data="sortable('/admin/reorder/tags')"> <div x-ref="list"> <div data-sortable-id="1"> <button data-sortable-handle> ...
 | The x-ref="list" container is optional (defaults to the x-data element).
 | Items are dragged by their handle; the handle also supports ArrowUp / ArrowDown.
 | After every change the ids are POSTed in their new order.
 */
Alpine.data('sortable', (url) => ({
    dragging: null,
    status: null, // null | 'saving' | 'saved' | 'error'

    init() {
        this.$el.addEventListener('dragstart', (e) => this.onDragStart(e));
        this.$el.addEventListener('dragover', (e) => this.onDragOver(e));
        this.$el.addEventListener('dragend', () => this.onDragEnd());
        this.$el.addEventListener('keydown', (e) => this.onKeydown(e));
        this.$el.addEventListener('mousedown', (e) => this.arm(e));
        this.$el.addEventListener('touchstart', (e) => this.arm(e), { passive: true });
    },

    get list() {
        return this.$refs.list ?? this.$el;
    },

    items() {
        return [...this.list.children].filter((el) => el.dataset.sortableId);
    },

    // Only the handle makes a row draggable, so links/buttons inside keep working.
    arm(e) {
        const handle = e.target.closest('[data-sortable-handle]');
        const item = e.target.closest('[data-sortable-id]');
        this.items().forEach((el) => el.removeAttribute('draggable'));
        if (handle && item && item.parentElement === this.list) item.setAttribute('draggable', 'true');
    },

    onDragStart(e) {
        const item = e.target.closest('[data-sortable-id]');
        if (!item || item.parentElement !== this.list) return;
        e.stopPropagation();
        this.dragging = item;
        e.dataTransfer.effectAllowed = 'move';
        e.dataTransfer.setData('text/plain', item.dataset.sortableId);
        requestAnimationFrame(() => item.classList.add('opacity-40'));
    },

    onDragOver(e) {
        if (!this.dragging) return;
        e.preventDefault();
        const target = e.target.closest('[data-sortable-id]');
        if (!target || target === this.dragging || target.parentElement !== this.list) return;
        const rect = target.getBoundingClientRect();
        const after = e.clientY > rect.top + rect.height / 2;
        this.list.insertBefore(this.dragging, after ? target.nextSibling : target);
    },

    onDragEnd() {
        if (!this.dragging) return;
        this.dragging.classList.remove('opacity-40');
        this.dragging.removeAttribute('draggable');
        this.dragging = null;
        this.save();
    },

    onKeydown(e) {
        if (!['ArrowUp', 'ArrowDown'].includes(e.key) || !e.target.closest('[data-sortable-handle]')) return;
        const item = e.target.closest('[data-sortable-id]');
        if (!item || item.parentElement !== this.list) return;
        e.preventDefault();
        e.stopPropagation();
        const sibling = e.key === 'ArrowUp' ? item.previousElementSibling : item.nextElementSibling;
        if (!sibling?.dataset.sortableId) return;
        this.list.insertBefore(item, e.key === 'ArrowUp' ? sibling : sibling.nextSibling);
        e.target.focus();
        this.save();
    },

    async save() {
        this.status = 'saving';
        try {
            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({ ids: this.items().map((el) => Number(el.dataset.sortableId)) }),
            });
            this.status = response.ok ? 'saved' : 'error';
        } catch {
            this.status = 'error';
        }
        if (this.status === 'saved') setTimeout(() => (this.status = null), 1500);
    },
}));

window.Alpine = Alpine;
Alpine.start();
