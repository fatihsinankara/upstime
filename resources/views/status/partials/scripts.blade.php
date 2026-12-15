{{-- Alpine components of the public status page. Registered before Alpine starts (app.js is a deferred module). --}}
<script>
    document.addEventListener('alpine:init', () => {
        // 90-day uptime strip with an accessible, keyboard-driven tooltip.
        Alpine.data('uptimeStrip', (days) => ({
            days,
            active: null,
            x: 0,

            get tip() {
                return this.active === null ? null : this.days[this.active];
            },

            get tipStyle() {
                const width = this.$refs.bars.clientWidth;
                const tipWidth = Math.min(240, width);
                const left = Math.max(0, Math.min(this.x - tipWidth / 2, width - tipWidth));
                return `left:${left}px;width:${tipWidth}px`;
            },

            visible() {
                return [...this.$refs.bars.children]
                    .map((el, i) => (el.offsetParent !== null ? i : null))
                    .filter((i) => i !== null);
            },

            show(index) {
                const bar = this.$refs.bars.children[index];
                if (!bar) return;
                const box = this.$refs.bars.getBoundingClientRect();
                const rect = bar.getBoundingClientRect();
                this.x = rect.left - box.left + rect.width / 2;
                this.active = index;
            },

            hover(event) {
                const bar = event.target.closest('[data-day]');
                if (bar) this.show(Number(bar.dataset.day));
            },

            step(delta) {
                const visible = this.visible();
                let pos = visible.indexOf(this.active);
                pos = pos === -1 ? visible.length - 1 : Math.max(0, Math.min(visible.length - 1, pos + delta));
                this.show(visible[pos]);
            },

            edge(last) {
                const visible = this.visible();
                this.show(last ? visible[visible.length - 1] : visible[0]);
            },

            hide() {
                this.active = null;
            },
        }));

        // Refreshes the page content in place every N seconds (no full reload, no flicker).
        Alpine.data('statusRefresher', (seconds) => ({
            timer: null,
            last: Date.now(),

            init() {
                if (!seconds) return;
                this.timer = setInterval(() => this.refresh(), seconds * 1000);
                this.onVisible = () => {
                    if (!document.hidden && Date.now() - this.last > seconds * 1000) this.refresh();
                };
                document.addEventListener('visibilitychange', this.onVisible);
            },

            destroy() {
                clearInterval(this.timer);
                document.removeEventListener('visibilitychange', this.onVisible);
            },

            async refresh() {
                // Do not pull the rug from under someone reading a tooltip with the keyboard.
                const focused = document.activeElement;
                if (document.hidden || (this.$el.contains(focused) && focused.matches('[aria-describedby]'))) return;

                try {
                    const response = await fetch(window.location.href, { headers: { Accept: 'text/html' }, cache: 'no-store' });
                    if (!response.ok) return;
                    const html = await response.text();
                    const fresh = new DOMParser().parseFromString(html, 'text/html').querySelector('[data-status-content]');
                    if (fresh) this.$refs.content.innerHTML = fresh.innerHTML;
                    this.last = Date.now();
                } catch (e) {
                    // Offline or server error: keep the current content and try again later.
                }
            },
        }));
    });
</script>
