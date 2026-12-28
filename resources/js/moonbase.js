// Moon Base Contest map: the whole Moon, then our South Pole perimeter, then
// its numbered quadrants. One canvas, three camera positions. World units: the
// Moon's radius is 1, the south pole is straight down.

const AREA = { x: 0, y: 0.86, half: 0.09 }; // the contest perimeter, a square around the pole region

function rng(seed) {
    return () => {
        seed = (seed * 1664525 + 1013904223) % 4294967296;
        return seed / 4294967296;
    };
}

function craters() {
    const rand = rng(7);
    const list = [];

    // Large and medium craters across the disc.
    for (let i = 0; i < 170; i++) {
        const a = rand() * Math.PI * 2;
        const d = Math.sqrt(rand()) * 0.97;
        list.push({ x: Math.cos(a) * d, y: Math.sin(a) * d, r: 0.012 + rand() ** 3 * 0.11 });
    }

    // Small craters in and around the pole region, for detail when zoomed.
    for (let i = 0; i < 420; i++) {
        list.push({
            x: AREA.x + (rand() - 0.5) * AREA.half * 3.2,
            y: AREA.y + (rand() - 0.5) * AREA.half * 2.6,
            r: 0.0015 + rand() ** 3 * 0.02,
        });
    }

    return list.filter((c) => Math.hypot(c.x, c.y) + c.r < 1);
}

const CRATERS = craters();

export default function moonMap(config) {
    return {
        columns: config.columns,
        rows: config.rows,
        open: config.open,
        mapUrl: config.mapUrl,
        selectable: config.selectable ?? false,
        mine: new Set(config.mine ?? []),
        reserved: new Set(),
        selected: config.selected ?? null,
        view: 'moon',
        hover: null,
        goTo: '',
        camera: { x: 0, y: 0, scale: 1 },
        size: 0,
        drag: null,
        timer: null,

        init() {
            const canvas = this.$refs.canvas;
            this.ctx = canvas.getContext('2d');

            const resize = () => {
                this.size = Math.min(canvas.parentElement.clientWidth, 720);
                const dpr = window.devicePixelRatio || 1;
                canvas.width = this.size * dpr;
                canvas.height = this.size * dpr;
                canvas.style.width = this.size + 'px';
                canvas.style.height = this.size + 'px';
                this.ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
                this.camera = this.cameraFor(this.view);
                this.draw();
            };

            new ResizeObserver(resize).observe(canvas.parentElement);
            resize();

            this.load();
            this.timer = setInterval(() => this.load(), 30000);

            // Pinpoint a zone straight away (the player's own zone).
            if (config.focus) {
                this.goTo = String(config.focus);
                this.jump();
            }

            if (this.$wire && config.model) {
                this.$watch('selected', (value) => this.$wire.set(config.model, value, false));
            }
        },

        destroy() {
            clearInterval(this.timer);
        },

        async load() {
            try {
                const res = await fetch(this.mapUrl, { headers: { Accept: 'application/json' } });
                const data = await res.json();
                this.reserved = new Set(data.reserved);
                this.open = data.open;
                this.draw();
            } catch (e) {
                // The map still works; reserved quadrants show again on the next refresh.
            }
        },

        // Camera ---------------------------------------------------------------

        cameraFor(view) {
            if (view === 'pole') {
                return { x: AREA.x, y: AREA.y - 0.02, scale: this.size / (AREA.half * 2 * 2.4) };
            }

            if (view === 'grid') {
                return { x: AREA.x, y: AREA.y, scale: this.size / (AREA.half * 2 * 1.04) };
            }

            return { x: 0, y: 0, scale: this.size / 2.2 };
        },

        show(view) {
            this.view = view;
            this.animateTo(this.cameraFor(view));
        },

        animateTo(target, ms = 650) {
            const from = { ...this.camera };
            const start = performance.now();
            const ease = (t) => 1 - Math.pow(1 - t, 3);

            const step = (now) => {
                const t = Math.min(1, (now - start) / ms);
                const k = ease(t);
                const scale = Math.exp(Math.log(from.scale) + (Math.log(target.scale) - Math.log(from.scale)) * k);
                this.camera = { x: from.x + (target.x - from.x) * k, y: from.y + (target.y - from.y) * k, scale };
                this.draw();

                if (t < 1) {
                    requestAnimationFrame(step);
                }
            };

            requestAnimationFrame(step);
        },

        zoom(factor, sx = this.size / 2, sy = this.size / 2) {
            if (this.view !== 'grid') {
                this.show(factor > 1 ? (this.view === 'moon' ? 'pole' : 'grid') : 'moon');
                return;
            }

            const base = this.cameraFor('grid').scale;
            const scale = Math.min(base * 16, Math.max(base, this.camera.scale * factor));
            const [wx, wy] = this.toWorld(sx, sy);
            this.camera = { x: wx - (sx - this.size / 2) / scale, y: wy - (sy - this.size / 2) / scale, scale };
            this.clamp();
            this.draw();
        },

        clamp() {
            const pad = AREA.half * 1.1;
            this.camera.x = Math.min(AREA.x + pad, Math.max(AREA.x - pad, this.camera.x));
            this.camera.y = Math.min(AREA.y + pad, Math.max(AREA.y - pad, this.camera.y));
        },

        toScreen(x, y) {
            return [(x - this.camera.x) * this.camera.scale + this.size / 2, (y - this.camera.y) * this.camera.scale + this.size / 2];
        },

        toWorld(sx, sy) {
            return [(sx - this.size / 2) / this.camera.scale + this.camera.x, (sy - this.size / 2) / this.camera.scale + this.camera.y];
        },

        // Quadrants ------------------------------------------------------------

        cellSize() {
            return (AREA.half * 2) / this.columns;
        },

        quadrantAt(sx, sy) {
            const [wx, wy] = this.toWorld(sx, sy);
            const col = Math.floor((wx - (AREA.x - AREA.half)) / this.cellSize());
            const row = Math.floor((wy - (AREA.y - AREA.half)) / this.cellSize());

            if (col < 0 || row < 0 || col >= this.columns || row >= this.rows) {
                return null;
            }

            return row * this.columns + col + 1;
        },

        stateOf(q) {
            if (q > this.open) return 'closed';
            if (this.mine.has(q)) return 'mine';
            if (q === this.selected) return 'selected';
            if (this.reserved.has(q)) return 'reserved';
            return 'available';
        },

        label(q) {
            return 'Z-' + String(q).padStart(5, '0');
        },

        hoverText() {
            if (!this.hover) return '';
            const words = { closed: 'opens later', mine: 'yours', selected: 'your choice', reserved: 'taken', available: 'available' };
            return this.label(this.hover) + ': ' + words[this.stateOf(this.hover)];
        },

        choose(q) {
            if (!this.selectable || !q || this.stateOf(q) !== 'available') return;
            this.selected = q;
            this.draw();
        },

        jump() {
            const q = parseInt(String(this.goTo).replace(/\D/g, ''), 10);

            if (!q || q < 1 || q > this.columns * this.rows) return;

            const row = Math.floor((q - 1) / this.columns);
            const col = (q - 1) % this.columns;
            const c = this.cellSize();
            this.view = 'grid';
            this.animateTo({
                x: AREA.x - AREA.half + (col + 0.5) * c,
                y: AREA.y - AREA.half + (row + 0.5) * c,
                scale: this.cameraFor('grid').scale * 10,
            });
            this.hover = q;
            this.choose(q);
        },

        // Pointer --------------------------------------------------------------

        point(e) {
            const r = this.$refs.canvas.getBoundingClientRect();
            return [e.clientX - r.left, e.clientY - r.top];
        },

        down(e) {
            const [sx, sy] = this.point(e);
            this.drag = { sx, sy, x: this.camera.x, y: this.camera.y, moved: false };
            this.$refs.canvas.setPointerCapture(e.pointerId);
        },

        move(e) {
            const [sx, sy] = this.point(e);

            if (this.drag && this.view === 'grid') {
                const dx = sx - this.drag.sx;
                const dy = sy - this.drag.sy;

                if (Math.abs(dx) + Math.abs(dy) > 4) this.drag.moved = true;

                if (this.drag.moved) {
                    this.camera.x = this.drag.x - dx / this.camera.scale;
                    this.camera.y = this.drag.y - dy / this.camera.scale;
                    this.clamp();
                }
            }

            const q = this.view === 'grid' ? this.quadrantAt(sx, sy) : null;

            if (q !== this.hover || this.drag?.moved) {
                this.hover = q;
                this.draw();
            }
        },

        up(e) {
            const [sx, sy] = this.point(e);
            const clicked = this.drag && !this.drag.moved;
            this.drag = null;

            if (!clicked) return;

            if (this.view === 'moon') return this.show('pole');
            if (this.view === 'pole') return this.show('grid');
            this.choose(this.quadrantAt(sx, sy));
        },

        wheel(e) {
            if (this.view !== 'grid') return;
            e.preventDefault();
            const [sx, sy] = this.point(e);
            this.zoom(e.deltaY < 0 ? 1.25 : 0.8, sx, sy);
        },

        // Drawing --------------------------------------------------------------

        draw() {
            const ctx = this.ctx;
            const s = this.size;

            if (!ctx || !s) return;

            ctx.clearRect(0, 0, s, s);
            ctx.fillStyle = '#05070d';
            ctx.fillRect(0, 0, s, s);

            this.drawMoon(ctx);
            this.drawArea(ctx);

            if (this.camera.scale > this.cameraFor('pole').scale * 1.05) {
                this.drawGrid(ctx);
            }
        },

        drawMoon(ctx) {
            const [cx, cy] = this.toScreen(0, 0);
            const r = this.camera.scale;
            const g = ctx.createRadialGradient(cx - r * 0.3, cy - r * 0.35, r * 0.1, cx, cy, r);
            g.addColorStop(0, '#d9d6cf');
            g.addColorStop(0.7, '#9d9a94');
            g.addColorStop(1, '#5b5955');

            ctx.save();
            ctx.beginPath();
            ctx.arc(cx, cy, r, 0, Math.PI * 2);
            ctx.fillStyle = g;
            ctx.shadowColor = 'rgba(232,184,74,0.25)';
            ctx.shadowBlur = Math.min(40, r * 0.1);
            ctx.fill();
            ctx.restore();

            ctx.save();
            ctx.beginPath();
            ctx.arc(cx, cy, r, 0, Math.PI * 2);
            ctx.clip();

            for (const c of CRATERS) {
                const [x, y] = this.toScreen(c.x, c.y);
                const cr = c.r * this.camera.scale;

                if (cr < 0.6 || x + cr < 0 || y + cr < 0 || x - cr > this.size || y - cr > this.size) continue;

                ctx.beginPath();
                ctx.arc(x, y, cr, 0, Math.PI * 2);
                ctx.fillStyle = 'rgba(60,58,55,0.28)';
                ctx.fill();
                ctx.lineWidth = Math.max(0.5, cr * 0.12);
                ctx.strokeStyle = 'rgba(235,232,225,0.28)';
                ctx.stroke();
            }

            // Long shadows near the pole.
            const shade = ctx.createLinearGradient(0, cy + r * 0.55, 0, cy + r);
            shade.addColorStop(0, 'rgba(5,7,13,0)');
            shade.addColorStop(1, 'rgba(5,7,13,0.45)');
            ctx.fillStyle = shade;
            ctx.fillRect(0, 0, this.size, this.size);
            ctx.restore();
        },

        drawArea(ctx) {
            const [x, y] = this.toScreen(AREA.x - AREA.half, AREA.y - AREA.half);
            const side = AREA.half * 2 * this.camera.scale;

            ctx.save();
            ctx.lineWidth = 2;
            ctx.strokeStyle = '#e8b84a';
            ctx.shadowColor = 'rgba(232,184,74,0.8)';
            ctx.shadowBlur = 8;
            ctx.strokeRect(x, y, side, side);
            ctx.restore();

            if (this.view !== 'grid' && side > 24) {
                ctx.fillStyle = '#f3d68a';
                ctx.font = '600 13px ui-sans-serif, system-ui, sans-serif';
                ctx.textAlign = 'center';
                ctx.fillText('Contest area: South Pole region', x + side / 2, Math.max(16, y - 8));
            }
        },

        drawGrid(ctx) {
            const c = this.cellSize();
            const px = c * this.camera.scale;
            const [x0, y0] = this.toScreen(AREA.x - AREA.half, AREA.y - AREA.half);
            const first = Math.max(0, Math.floor(-x0 / px));
            const last = Math.min(this.columns - 1, Math.ceil((this.size - x0) / px));
            const top = Math.max(0, Math.floor(-y0 / px));
            const bottom = Math.min(this.rows - 1, Math.ceil((this.size - y0) / px));
            const fills = {
                closed: 'rgba(5,7,13,0.55)',
                mine: 'rgba(16,185,129,0.85)',
                selected: 'rgba(232,184,74,0.95)',
                reserved: 'rgba(220,38,38,0.7)',
            };

            for (let row = top; row <= bottom; row++) {
                for (let col = first; col <= last; col++) {
                    const q = row * this.columns + col + 1;
                    const fill = fills[this.stateOf(q)];

                    if (fill) {
                        ctx.fillStyle = fill;
                        ctx.fillRect(x0 + col * px, y0 + row * px, px, px);
                    }
                }
            }

            // Grid lines, fading in as the cells get bigger.
            ctx.strokeStyle = `rgba(243,214,138,${Math.min(0.45, px / 30)})`;
            ctx.lineWidth = 0.5;
            ctx.beginPath();
            for (let col = first; col <= last + 1; col++) {
                ctx.moveTo(x0 + col * px, y0 + top * px);
                ctx.lineTo(x0 + col * px, y0 + (bottom + 1) * px);
            }
            for (let row = top; row <= bottom + 1; row++) {
                ctx.moveTo(x0 + first * px, y0 + row * px);
                ctx.lineTo(x0 + (last + 1) * px, y0 + row * px);
            }
            ctx.stroke();

            if (px >= 26) {
                ctx.fillStyle = 'rgba(255,255,255,0.9)';
                ctx.font = `${Math.min(13, px / 3.6)}px ui-monospace, monospace`;
                ctx.textAlign = 'center';
                ctx.textBaseline = 'middle';
                for (let row = top; row <= bottom; row++) {
                    for (let col = first; col <= last; col++) {
                        ctx.fillText(String(row * this.columns + col + 1), x0 + (col + 0.5) * px, y0 + (row + 0.5) * px);
                    }
                }
            }

            if (this.hover) {
                const row = Math.floor((this.hover - 1) / this.columns);
                const col = (this.hover - 1) % this.columns;
                ctx.lineWidth = 2;
                ctx.strokeStyle = '#ffffff';
                ctx.strokeRect(x0 + col * px, y0 + row * px, px, px);
            }
        },
    };
}

document.addEventListener('alpine:init', () => {
    window.Alpine.data('moonMap', moonMap);
});
