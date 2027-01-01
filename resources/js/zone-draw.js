// The electronic zone draw: available zone numbers run past quickly, slow down
// and stop. On a paid order it stops on the zones the server already assigned;
// this only reveals them. In demo mode it stops on any available zone and
// reserves nothing.

const pause = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

export default function zoneDraw(config) {
    return {
        zones: config.zones ?? [],
        demo: config.demo ?? false,
        state: 'idle', // idle, rolling, done
        current: null,
        landed: [],
        reserved: new Set(),
        open: config.open,
        skipped: false,
        dead: false,

        init() {
            if (this.demo) return;

            if (this.calm() || this.seen()) {
                this.finish();
                return;
            }

            this.run();
        },

        destroy() {
            this.dead = true;
        },

        calm() {
            return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        },

        // A reload shows the result straight away instead of drawing again.
        seen() {
            try {
                return localStorage.getItem(config.key) !== null;
            } catch (e) {
                return false;
            }
        },

        async run() {
            if (this.state === 'rolling') return;

            this.state = 'rolling';
            this.skipped = false;
            this.landed = [];
            await this.load();

            const targets = this.demo ? [this.randomAvailable()] : this.zones;

            for (const [i, zone] of targets.entries()) {
                if (this.skipped || this.dead) break;
                if (!this.calm()) await this.roll(i === 0 ? 3400 : Math.min(900, 5000 / (targets.length - 1)));
                if (this.skipped || this.dead) break;
                this.current = zone;
                this.landed.push(zone);
                if (i === 0 && targets.length > 1 && !this.calm()) await pause(500);
            }

            if (!this.dead) this.finish(targets);
        },

        async roll(ms) {
            const start = performance.now();
            let t = 0;

            while (t < 1 && !this.skipped && !this.dead) {
                this.current = this.randomAvailable();
                await pause(55 + 300 * t ** 4);
                t = (performance.now() - start) / ms;
            }
        },

        finish(targets = this.zones) {
            this.landed = [...targets];
            this.current = targets[targets.length - 1] ?? null;
            this.state = 'done';

            if (!this.demo) {
                try {
                    localStorage.setItem(config.key, '1');
                } catch (e) {
                    // Private browsing: the draw simply plays again next time.
                }
            }
        },

        async load() {
            try {
                const res = await fetch(config.mapUrl, { headers: { Accept: 'application/json' }, signal: AbortSignal.timeout(2000) });
                const data = await res.json();
                this.reserved = new Set(data.reserved);
                this.open = data.open;
            } catch (e) {
                // Without the list the numbers still run; the result is never affected.
            }
        },

        randomAvailable() {
            let zone = 1;

            for (let i = 0; i < 200; i++) {
                zone = 1 + Math.floor(Math.random() * this.open);
                if (!this.reserved.has(zone)) break;
            }

            return zone;
        },

        label(zone) {
            return zone ? 'Z-' + String(zone).padStart(5, '0') : 'Z-\u2022\u2022\u2022\u2022\u2022';
        },
    };
}

document.addEventListener('alpine:init', () => {
    window.Alpine.data('zoneDraw', zoneDraw);
});
