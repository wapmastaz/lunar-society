{{-- Plain-language explanation of how zones are assigned. --}}
<ol {{ $attributes->class('grid gap-5') }}>
    @foreach ([
        ['You register and pay', 'Choose how many zones you want. There is nothing to work out and no number to type.'],
        ['Our system draws from the available zones', 'A secure random generator picks from the zones nobody holds. Our staff never choose a zone for anyone.'],
        ['You watch the numbers stop on your zone', 'Available zone numbers run across your screen, slow down and stop on the zone assigned to you.'],
        ['The zone is yours alone', 'It is reserved in your name, marked as taken on the map and final.'],
    ] as $i => [$title, $text])
        <li class="flex gap-4">
            <span class="grid size-9 shrink-0 place-items-center rounded-full bg-gold font-display text-lg text-ink">{{ $i + 1 }}</span>
            <div>
                <h3 class="font-semibold text-white">{{ $title }}</h3>
                <p class="mt-1 text-sm leading-relaxed text-zinc-300">{{ $text }}</p>
            </div>
        </li>
    @endforeach
</ol>
<p class="mt-5 text-sm text-zinc-400">The moving numbers show you the result of the draw; they do not decide it. Want a particular zone instead? Add ${{ number_format(\App\Services\Contest::choiceFeeCents() / 100) }} to your order and choose on the map.</p>
