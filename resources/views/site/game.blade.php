@php
    $entry = (int) (\App\Services\Contest::packages()[1] ?? 2500);
    $combo = \App\Models\Product::firstWhere('slug', 'new-year-combo');
    $comboMembership = (int) round(((float) config('lunar.offerings.new-year-combo')) * 100);
    $comboTotal = $comboMembership + $entry;
    $regularTotal = (int) round(((float) config('lunar.offerings.member')) * 100) + $entry;
    $expires = config('lunar.new_year_combo.expires');
    $money = fn (int $cents) => '$'.number_format($cents / 100);
@endphp
<x-layouts::site title="Be a Gamer: The Virtual Moon Base Game">
    {{-- Hero: the question the game asks, with the draw itself as the centerpiece, over a lunar horizon. --}}
    <header class="relative isolate overflow-hidden border-b border-white/10">
        <div aria-hidden="true" class="absolute left-1/2 top-[58%] -z-10 aspect-square w-[220vw] -translate-x-1/2 rounded-full border-t border-gold/40 bg-[radial-gradient(circle_at_50%_0%,_#3a3a3f_0%,_#17181f_22%,_#070a12_48%)] shadow-[0_-30px_120px_-20px_rgba(232,184,74,0.35)] lg:top-[62%] lg:w-[150vw]"></div>
        <div class="mx-auto grid max-w-6xl items-center gap-12 px-4 py-16 sm:px-6 sm:py-24 lg:grid-cols-[1.15fr_1fr]">
            <div class="text-center lg:text-left">
                <h1 class="animate-rise font-display text-5xl leading-[1.02] text-white sm:text-7xl">Where will the first <span class="text-gold-sheen text-gold">Moon Base</span> be built?</h1>
                <p class="animate-rise mx-auto mt-6 max-w-xl text-lg text-zinc-200 sm:text-xl lg:mx-0" style="--reveal-delay: 120ms">Be a Gamer. Hold a numbered zone at the lunar South Pole, and if it is closest to the official site, you win our Grand Prize.</p>
                <div class="animate-rise mt-8 flex flex-wrap justify-center gap-3 lg:justify-start" style="--reveal-delay: 240ms">
                    <a href="{{ route('moonbase') }}#play" class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-b from-gold-light to-gold px-7 py-3.5 text-lg font-bold text-ink shadow-lg shadow-gold/25 transition hover:brightness-110">Register and play <flux:icon.chevron-right class="size-5" /></a>
                    <a href="{{ route('moonbase') }}#map" class="inline-flex items-center gap-2 rounded-xl border border-white/25 bg-ink/60 px-6 py-3.5 font-semibold text-white hover:bg-white/10">Explore the Moon map</a>
                </div>
                <p class="animate-rise mt-5 text-sm text-zinc-300" style="--reveal-delay: 320ms">{{ $money($entry) }} a zone for members. New here? Join and play for {{ $money($comboTotal) }}.</p>
            </div>
            <x-zone-draw demo class="animate-rise w-full max-lg:mx-auto max-lg:max-w-md" style="--reveal-delay: 240ms" />
        </div>
    </header>

    <div class="mx-auto max-w-4xl px-4 py-14 sm:px-6 sm:py-20">
        <section data-reveal aria-labelledby="about-game">
            <h2 id="about-game" class="font-display text-4xl text-white sm:text-5xl">Humanity is going back to the Moon. Play a part in it.</h2>
            <p class="mt-5 text-lg leading-relaxed text-zinc-300">The lunar South Pole is the region NASA has chosen to explore for a lasting human presence. Nobody knows yet exactly where the first base will stand. That is the game.</p>
            <p class="mt-4 text-lg leading-relaxed text-zinc-300">We have mapped a proposed perimeter there into {{ number_format(\App\Services\Contest::totalQuadrants()) }} numbered zones. Each zone can be held by only one player, and one player can hold many. When the official Moon Base location is designated, the player whose zone is closest to it wins the Grand Prize.</p>
            <p class="mt-4 text-lg leading-relaxed text-zinc-300">Every zone also does some good: ${{ number_format(config('contest.fund_per_selection_cents') / 100) }} of each one goes to our <a href="{{ route('fund') }}" class="text-gold underline underline-offset-2">Fallen Astronauts Educational Fund</a>, helping children who lost a loved one.</p>
        </section>

        <section class="mt-16" data-reveal aria-labelledby="draw-works">
            <h2 id="draw-works" class="font-display text-3xl text-white sm:text-4xl">How your zone is assigned</h2>
            <div class="mt-6"><x-zone-draw-steps class="gap-x-8 sm:grid-cols-2" /></div>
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
            <p class="mt-4 text-sm text-zinc-400">Your membership is valid through {{ $expires }}. The combo is available from January 1, 2027.</p>
        </section>

        <section class="mt-14" data-reveal aria-labelledby="how-to">
            <h2 id="how-to" class="font-display text-3xl text-white sm:text-4xl">How to register</h2>
            <ol class="mt-6 grid gap-5 sm:grid-cols-2">
                @foreach ([
                    ['Open the game page', 'Go to the game page and scroll to "Register and play". Have your email ready.'],
                    ['Membership', 'Already a member? Enter your membership number (like LSN-000123) and your email. New? Tick "I am not a member yet" and your membership is added to your entry.'],
                    ['Game entry', 'Choose a package. The electronic draw assigns your zones at no extra cost. Prefer to choose your own? Add $'.number_format(\App\Services\Contest::choiceFeeCents() / 100).' to your order and pick them on the map.'],
                    ['Pay and get your confirmation', 'Pay securely by card. Watch the numbers stop on your zone, then keep your confirmation number.'],
                ] as $i => [$title, $text])
                    <li class="panel p-6">
                        <span class="grid size-9 place-items-center rounded-full bg-gold font-display text-lg text-ink">{{ $i + 1 }}</span>
                        <h3 class="mt-3 text-lg font-semibold text-white">{{ $title }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-zinc-300">{{ $text }}</p>
                    </li>
                @endforeach
            </ol>
            <x-contest-what-you-receive class="mt-6" />
        </section>

        <section class="mt-14 text-center" data-reveal>
            <a href="{{ route('moonbase') }}#play" class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-b from-gold-light to-gold px-8 py-4 text-lg font-bold text-ink shadow-lg shadow-gold/25 transition hover:brightness-110">Be a Gamer: register now <flux:icon.chevron-right class="size-5" /></a>
            <p class="mt-4 text-sm text-zinc-400">Read the <a href="{{ route('moonbase.rules') }}" class="text-gold underline underline-offset-2">official rules</a>. The Lunar Society is the sole sponsor of the game, which is not affiliated with or endorsed by NASA.</p>
        </section>
    </div>
</x-layouts::site>
