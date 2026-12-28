@props(['selectable' => false, 'model' => null, 'mine' => [], 'selected' => null, 'focus' => null])

{{-- Moon Base Contest map: whole Moon, the South Pole perimeter, then the numbered zones. --}}
<div
    x-data="moonMap({
        columns: {{ (int) config('contest.grid.columns') }},
        rows: {{ (int) config('contest.grid.rows') }},
        open: {{ \App\Services\Contest::openQuadrants() }},
        mapUrl: @js(route('moonbase.map')),
        selectable: @js((bool) $selectable),
        model: @js($model),
        mine: @js(array_values($mine)),
        selected: @js($selected),
        focus: @js($focus),
    })"
    @map-focus.window="goTo = $event.detail.quadrant; jump()"
    wire:ignore
    {{ $attributes->class('rounded-3xl border border-white/10 bg-ink-deep p-3 sm:p-5') }}
>
    <div class="flex flex-wrap items-center gap-2" role="toolbar" aria-label="Map view">
        <button type="button" @click="show('moon')" :class="view === 'moon' ? 'bg-gold text-ink' : 'bg-white/5 text-zinc-200 hover:bg-white/10'" class="rounded-full px-3.5 py-1.5 text-sm font-semibold transition">1. The Moon</button>
        <button type="button" @click="show('pole')" :class="view === 'pole' ? 'bg-gold text-ink' : 'bg-white/5 text-zinc-200 hover:bg-white/10'" class="rounded-full px-3.5 py-1.5 text-sm font-semibold transition">2. South Pole</button>
        <button type="button" @click="show('grid')" :class="view === 'grid' ? 'bg-gold text-ink' : 'bg-white/5 text-zinc-200 hover:bg-white/10'" class="rounded-full px-3.5 py-1.5 text-sm font-semibold transition">3. Zones</button>
        <span class="ms-auto flex gap-1">
            <button type="button" @click="zoom(1.5)" class="grid size-8 place-items-center rounded-full bg-white/5 text-lg text-white hover:bg-white/10" aria-label="Zoom in">+</button>
            <button type="button" @click="zoom(1 / 1.5)" class="grid size-8 place-items-center rounded-full bg-white/5 text-lg text-white hover:bg-white/10" aria-label="Zoom out">&minus;</button>
        </span>
    </div>

    <div class="relative mt-3 flex justify-center">
        <canvas
            x-ref="canvas"
            class="touch-none rounded-2xl"
            :class="view === 'grid' ? (drag ? 'cursor-grabbing' : 'cursor-crosshair') : 'cursor-zoom-in'"
            @pointerdown="down($event)"
            @pointermove="move($event)"
            @pointerup="up($event)"
            @pointerleave="hover = null; draw()"
            @wheel="wheel($event)"
            role="img"
            aria-label="Map of the Moon with the contest area at the South Pole, divided into numbered zones"
        ></canvas>
        <p x-show="hover" x-cloak x-text="hoverText()" class="pointer-events-none absolute left-3 top-3 rounded-lg bg-ink/90 px-3 py-1.5 font-mono text-sm text-white ring-1 ring-white/15"></p>
        <p x-show="view !== 'grid'" class="pointer-events-none absolute bottom-3 left-1/2 -translate-x-1/2 rounded-full bg-ink/80 px-4 py-1.5 text-xs text-zinc-200">Tap the map to zoom in</p>
    </div>

    <div class="mt-3 flex flex-wrap items-center justify-between gap-3 text-xs text-zinc-300">
        <ul class="flex flex-wrap gap-x-4 gap-y-1">
            <li class="flex items-center gap-1.5"><span class="size-3 rounded-sm border border-gold/50"></span> Available</li>
            <li class="flex items-center gap-1.5"><span class="size-3 rounded-sm bg-red-600/80"></span> Taken</li>
            @if ($selectable || $mine)
                <li class="flex items-center gap-1.5"><span class="size-3 rounded-sm bg-emerald-500"></span> Yours</li>
            @endif
            @if ($selectable)
                <li class="flex items-center gap-1.5"><span class="size-3 rounded-sm bg-gold"></span> Your choice</li>
            @endif
        </ul>
        <form @submit.prevent="jump()" class="flex items-center gap-2">
            <label for="moonmap-goto" class="text-zinc-300">Find zone</label>
            <input id="moonmap-goto" x-model="goTo" inputmode="numeric" placeholder="e.g. 4521" class="w-24 rounded-lg border border-white/15 bg-white/5 px-2.5 py-1.5 font-mono text-sm text-white placeholder:text-zinc-500 focus:border-gold focus:outline-none">
            <button type="submit" class="rounded-lg bg-white/10 px-3 py-1.5 text-sm font-semibold text-white hover:bg-white/15">Go</button>
        </form>
    </div>
    <p class="mt-2 text-xs text-zinc-400">{{ number_format(\App\Services\Contest::totalQuadrants()) }} zones of about {{ number_format(\App\Services\Contest::acresPerQuadrant()) }} lunar acres each, numbered 1 to {{ number_format(\App\Services\Contest::totalQuadrants()) }} row by row from the top left. Drag to move and scroll or use + and &minus; to zoom. Illustration, not to scale.</p>
</div>
