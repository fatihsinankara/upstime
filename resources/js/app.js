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

window.Alpine = Alpine;
Alpine.start();
