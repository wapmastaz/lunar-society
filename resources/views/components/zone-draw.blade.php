@props(['zones' => [], 'demo' => false, 'id' => 'demo'])

{{-- The electronic zone draw. Pass the order's assigned zones to reveal them, or "demo" for a sample run that reserves nothing. --}}
<div
    wire:ignore
    x-data="zoneDraw({
        zones: @js(array_values($zones)),
        demo: @js((bool) $demo),
        open: {{ \App\Services\Contest::openQuadrants() }},
        mapUrl: @js(route('moonbase.map')),
        key: @js('zone-draw-'.$id),
    })"
    {{ $attributes->class('rounded-3xl border border-gold/40 bg-ink-deep p-5 text-center shadow-2xl shadow-gold/10 sm:p-7') }}
>
    <p class="text-sm font-semibold text-gold-light">{{ $demo ? 'See how the electronic draw works' : 'Your electronic zone draw' }}</p>

    <div class="mt-4 rounded-2xl border bg-black/50 px-3 py-7 transition-colors duration-500" :class="state === 'done' ? 'border-gold' : 'border-white/15'">
        <p aria-hidden="true" class="whitespace-nowrap font-mono text-5xl font-medium tabular-nums sm:text-6xl" :class="state === 'done' ? 'text-gold' : (state === 'rolling' ? 'text-zinc-200' : 'text-zinc-500')" x-text="label(current)">Z-•••••</p>
    </div>

    <div class="mt-4 min-h-12 text-sm text-zinc-300" role="status">
        @if ($demo)
            <p x-show="state === 'idle'">Available zone numbers run past, slow down and stop on one zone.</p>
            <p x-show="state === 'rolling'" x-cloak>Running through the available zones…</p>
            <p x-show="state === 'done'" x-cloak>The draw stopped on <strong class="font-mono text-white" x-text="label(current)"></strong>. In a real entry, that zone would be yours.</p>
        @else
            <p x-show="state !== 'done'">Running through the available zones…</p>
            <p x-show="state === 'done'" x-cloak>{{ count($zones) > 1 ? 'These '.count($zones).' zones are' : 'Zone '.\App\Models\ContestSelection::format((int) ($zones[0] ?? 0)).' is' }} assigned to you and reserved in your name.</p>
        @endif
    </div>

    @if ($demo)
        <button type="button" @click="run()" :disabled="state === 'rolling'" class="mt-3 inline-flex items-center justify-center rounded-xl border border-gold/60 px-6 py-3 font-semibold text-gold-light transition hover:bg-gold/10 disabled:opacity-50" x-text="state === 'done' ? 'Run it again' : 'Try a sample draw'">Try a sample draw</button>
        <p class="mt-3 text-xs text-zinc-400">A sample only. It does not reserve a zone or enter you in the game.</p>
    @else
        @if (count($zones) > 1)
            <ul class="mt-2 flex flex-wrap justify-center gap-2" aria-label="Your zones">
                <template x-for="zone in landed" :key="zone">
                    <li class="rounded-lg bg-emerald-500/15 px-2.5 py-1 font-mono text-sm text-emerald-200" x-text="label(zone)"></li>
                </template>
            </ul>
        @endif
        <button type="button" x-show="state === 'rolling'" @click="skipped = true" class="mt-3 text-sm text-zinc-400 underline underline-offset-2 hover:text-white">Skip to the result</button>
    @endif
</div>
