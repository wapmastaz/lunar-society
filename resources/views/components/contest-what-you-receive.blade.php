{{-- The client's registration confirmation message: what a participant gets once payment is confirmed. --}}
<div {{ $attributes->class('rounded-2xl border border-gold/30 bg-gold/5 p-5 text-left sm:p-6') }}>
    <p class="font-semibold text-white">After you register and your payment is confirmed, you will receive:</p>
    <ul class="mt-3 space-y-2 text-sm text-zinc-200">
        @foreach ([
            ['Acknowledgement of your player status', 'you are officially a player in the game.'],
            ['A confirmation number', 'your reference for this entry, for example MB-3F9A21C4.'],
            ['Further instructions', 'your zones, your private player page and what happens next.'],
        ] as [$title, $text])
            <li class="flex gap-2.5"><flux:icon.check variant="micro" class="mt-0.5 size-4 shrink-0 text-gold" /><span><strong class="text-white">{{ $title }}:</strong> {{ $text }}</span></li>
        @endforeach
    </ul>
    <p class="mt-3 text-sm text-zinc-400">You see it on screen right after paying, and we email you a copy.</p>
</div>
