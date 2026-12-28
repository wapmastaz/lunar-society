@php
    $entry = (int) (\App\Services\Contest::packages()[1] ?? 2500);
    $combo = \App\Models\Product::firstWhere('slug', 'new-year-combo');
    $comboMembership = (int) round(((float) config('lunar.offerings.new-year-combo')) * 100);
    $comboTotal = $comboMembership + $entry;
    $regularTotal = (int) round(((float) config('lunar.offerings.member')) * 100) + $entry;
    $expires = config('lunar.new_year_combo.expires');
    $holiday = \App\Models\Product::holidayOfferOpen();
    $holidayTotal = (int) round(((float) config('lunar.offerings.holiday-member')) * 100) + $entry;
    $money = fn (int $cents) => '$'.number_format($cents / 100);
@endphp
<x-layouts::site title="Be a Gamer: The Virtual Moon Base Game">
    <div class="mx-auto max-w-4xl px-4 py-14 sm:px-6 sm:py-20">
        <div class="text-center" data-reveal>
            <p class="eyebrow">The Virtual Moon Base Game</p>
            <h1 class="mt-4 font-display text-5xl leading-[1.05] text-white sm:text-7xl">Be a <span class="text-gold-sheen">Gamer</span></h1>
            <p class="mx-auto mt-5 max-w-2xl text-lg text-zinc-300">Pick your zones at the lunar South Pole. When the official Moon Base site is designated, the player whose zone is closest wins.</p>
            <div class="mt-8 flex flex-wrap justify-center gap-3">
                <a href="{{ route('moonbase') }}#play" class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-b from-gold-light to-gold px-7 py-3.5 text-lg font-bold text-ink shadow-lg shadow-gold/25 transition hover:brightness-110">Register and play <flux:icon.chevron-right class="size-5" /></a>
                <a href="{{ route('moonbase') }}" class="inline-flex items-center gap-2 rounded-xl border border-white/20 px-6 py-3.5 font-semibold text-white hover:bg-white/5">See the game and the map</a>
            </div>
        </div>

        <section class="mt-16" data-reveal aria-labelledby="about-game">
            <h2 id="about-game" class="font-display text-3xl text-white sm:text-4xl">What is the game?</h2>
            <p class="mt-4 text-lg leading-relaxed text-zinc-300">We have mapped a perimeter at the lunar South Pole into {{ number_format(\App\Services\Contest::totalQuadrants()) }} numbered zones. Each zone can be held by only one player, and one player can hold many. When the official Moon Base location is designated, the player whose zone is closest to it wins the Grand Prize. {{ $money($entry) }} gives you one zone, and prepaid packages hold up to 100.</p>
        </section>

        <section class="mt-14 rounded-3xl border-2 border-gold bg-gradient-to-br from-[#2a1d05] via-panel to-[#0d1530] p-8 sm:p-10" data-reveal aria-labelledby="membership-req">
            <p class="font-mono text-xs uppercase tracking-[0.3em] text-gold">Membership required</p>
            <h2 id="membership-req" class="mt-3 font-display text-3xl text-white sm:text-4xl">You must be a Lunar Society member to play</h2>
            <p class="mt-4 text-lg leading-relaxed text-zinc-200">Already a member? Enter your membership number and the email you joined with. Not a member yet? You can join and enter the game in one step, with the offer below.</p>
        </section>

        <section class="mt-14" data-reveal aria-labelledby="combo">
            <p class="eyebrow">New Year Combo Special</p>
            <h2 id="combo" class="mt-3 font-display text-3xl text-white sm:text-4xl">Join and play for {{ $money($comboTotal) }}</h2>
            <div class="mt-6 grid gap-5 sm:grid-cols-2">
                <div class="panel border border-gold/40 p-6 text-center">
                    <p class="font-mono text-xs uppercase tracking-[0.2em] text-gold">New Year Combo</p>
                    <p class="mt-2 font-display text-6xl text-white">{{ $money($comboTotal) }}</p>
                    <p class="mt-3 text-zinc-300">A membership through <strong class="text-white">{{ $expires }}</strong> ({{ $money($comboMembership) }}) plus one game entry ({{ $money($entry) }}).</p>
                </div>
                <div class="panel p-6 text-center">
                    <p class="font-mono text-xs uppercase tracking-[0.2em] text-zinc-400">Regular value</p>
                    <p class="mt-2 font-display text-6xl text-zinc-500 line-through decoration-gold/70">{{ $money($regularTotal) }}</p>
                    <p class="mt-3 text-zinc-300">The annual membership ({{ $money($regularTotal - $entry) }}) plus one game entry. You save {{ $money($regularTotal - $comboTotal) }}.</p>
                </div>
            </div>
            <p class="mt-4 text-sm text-zinc-400">Your membership is valid through {{ $expires }}. The combo is available from January 1, 2027.@if ($holiday) Until December 31 the December Holiday special applies instead: join for {{ $money((int) round(((float) config('lunar.offerings.holiday-member')) * 100)) }} and play for {{ $money($holidayTotal) }} in total.@endif</p>
        </section>

        <section class="mt-14" data-reveal aria-labelledby="how-to">
            <h2 id="how-to" class="font-display text-3xl text-white sm:text-4xl">How to register</h2>
            <ol class="mt-6 grid gap-5 sm:grid-cols-2">
                @foreach ([
                    ['Open the game page', 'Go to the game page and scroll to "Register and play". Have your email ready.'],
                    ['Membership', 'Already a member? Enter your membership number (like LSN-000123) and your email. New? Tick "I am not a member yet" and your membership is added to your entry.'],
                    ['Game entry', 'Choose a package. By default we draw your zones at random as soon as you pay. Prefer to choose your own zones? Add $'.number_format(\App\Services\Contest::choiceFeeCents() / 100).' to your order and pick them on the map.'],
                    ['Pay and get your confirmation', 'Pay securely by card. We then email you your membership number and your zones, with a private link to your player page.'],
                ] as $i => [$title, $text])
                    <li class="panel p-6">
                        <span class="grid size-9 place-items-center rounded-full bg-gold font-display text-lg text-ink">{{ $i + 1 }}</span>
                        <h3 class="mt-3 text-lg font-semibold text-white">{{ $title }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-zinc-300">{{ $text }}</p>
                    </li>
                @endforeach
            </ol>
        </section>

        <section class="mt-14 text-center" data-reveal>
            <a href="{{ route('moonbase') }}#play" class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-b from-gold-light to-gold px-8 py-4 text-lg font-bold text-ink shadow-lg shadow-gold/25 transition hover:brightness-110">Be a Gamer: register now <flux:icon.chevron-right class="size-5" /></a>
            <p class="mt-4 text-sm text-zinc-400">Read the <a href="{{ route('moonbase.rules') }}" class="text-gold underline underline-offset-2">official rules</a>. The Lunar Society is the sole sponsor of the game, which is not affiliated with or endorsed by NASA.</p>
        </section>
    </div>
</x-layouts::site>
