<?php

use App\Models\Product;
use App\Models\Tier;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::site', ['overlayHeader' => true])] #[Title('Be Part of History')] class extends Component {
    #[Computed]
    public function tiers()
    {
        return Tier::orderBy('slot_start')->get();
    }

    #[Computed]
    public function contributions()
    {
        return Product::where('active', true)->whereIn('slug', Product::PAGE_ORDER)->get()
            ->filter(fn (Product $p) => $p->isAvailable())
            ->sortBy(fn (Product $p) => array_search($p->slug, Product::PAGE_ORDER, true))
            ->values();
    }
}; ?>

<div>
    {{-- The Charter opens the site, as the client asked. Full text lives on /charter. --}}
    @php $charter = config('lunar.charter'); @endphp
    <section id="charter" aria-labelledby="charter-heading" class="relative isolate overflow-hidden px-4 pb-16 pt-10 sm:px-6 lg:pb-20 lg:pt-32">
        <div aria-hidden="true" class="absolute left-1/2 top-24 -z-10 size-[34rem] -translate-x-1/2 rounded-full bg-gold/10 blur-3xl"></div>
        <div class="mx-auto max-w-3xl text-center">
            <x-logo-mark large class="animate-rise mx-auto size-52 drop-shadow-[0_10px_40px_rgba(232,184,74,0.25)] sm:size-64" />
            <h1 id="charter-heading" class="animate-rise mt-8 font-charter-title text-4xl font-bold uppercase leading-tight tracking-[0.1em] text-gold sm:text-6xl" style="--reveal-delay: 120ms">
                <a href="{{ route('charter') }}" class="transition hover:text-gold-light">Founders Charter</a>
            </h1>
            <div class="animate-rise mt-7" style="--reveal-delay: 200ms">
                @php
                    $entry = (int) (\App\Services\Contest::packages()[1] ?? 2500);
                    $comboCents = (int) round(((float) config('lunar.offerings.new-year-combo')) * 100) + $entry;
                    $regularCents = (int) round(((float) config('lunar.offerings.member')) * 100) + $entry;
                @endphp
                <p class="font-charter-title text-xl font-bold uppercase tracking-[0.12em] text-zinc-100 sm:text-2xl">Welcome to The Lunar Society Network</p>
                <p class="mx-auto mt-3 max-w-xl font-charter text-lg text-zinc-300">We are a growing community fostering peace in space. Join our Founders List, or play our Virtual Moon Base Game.</p>
                <div class="mt-6 flex flex-col items-center justify-center gap-3 sm:flex-row">
                    <flux:button href="{{ route('claim') }}" variant="primary" icon:trailing="chevron-right" class="animate-glow h-14 rounded-full px-8 font-charter-title text-base font-bold uppercase tracking-[0.08em]">Join Our {{ number_format(config('lunar.capacity')) }} Founders List</flux:button>
                    <flux:button href="{{ route('game') }}" variant="ghost" icon:trailing="chevron-right" class="h-14 rounded-full border border-gold/60 px-8 font-charter-title text-base font-bold uppercase tracking-[0.08em] text-gold hover:text-gold-light">Be a Gamer</flux:button>
                </div>
                <p class="mt-4 text-zinc-300"><a href="{{ route('moonbase') }}" class="font-semibold text-gold underline underline-offset-4 hover:text-gold-light">Already Registered? Click Here to Play Our Game</a></p>
                <p class="mx-auto mt-4 max-w-xl rounded-xl border border-gold/30 bg-gold/5 px-4 py-3 text-sm text-zinc-200"><span class="font-semibold text-gold">New Year Combo Special:</span> join and play for ${{ number_format($comboCents / 100) }} (a ${{ number_format($regularCents / 100) }} value), with membership through {{ config('lunar.new_year_combo.expires') }}.</p>
            </div>
            <div aria-hidden="true" class="animate-rise mx-auto mt-9 flex max-w-xs items-center gap-3 text-gold" style="--reveal-delay: 240ms"><span class="h-px flex-1 bg-gradient-to-r from-transparent to-gold"></span><flux:icon.star variant="solid" class="size-4" /><span class="h-px flex-1 bg-gradient-to-l from-transparent to-gold"></span></div>

            <p class="animate-rise mt-8 font-charter-title text-sm font-medium uppercase tracking-[0.3em] text-zinc-300" style="--reveal-delay: 240ms">Preamble</p>
            <p class="animate-rise mt-4 font-charter text-2xl italic leading-relaxed text-zinc-100 sm:text-[1.7rem]" style="--reveal-delay: 280ms">{{ $charter['preamble'] }}</p>

            <div class="animate-rise mt-10 rounded-2xl border border-gold/30 bg-panel/70 p-6 text-left sm:p-8" style="--reveal-delay: 360ms">
                <p class="font-charter-title text-sm font-medium uppercase tracking-[0.3em] text-gold">Our mission</p>
                <p class="mt-3 font-charter text-xl leading-relaxed text-zinc-100 sm:text-2xl">{{ $charter['mission'] }}</p>
                <p class="mt-3 font-charter text-lg leading-relaxed text-zinc-300 sm:text-xl">{{ $charter['peace'] }}</p>
            </div>

            <div class="animate-rise mt-8 flex flex-col items-center justify-center gap-3 sm:flex-row" style="--reveal-delay: 440ms">
                <flux:button href="{{ route('charter') }}" variant="ghost" icon:trailing="arrow-right" class="h-12 rounded-full border border-gold/50 px-6 text-base text-gold hover:text-gold-light">Read the full Charter</flux:button>
                <flux:button href="{{ route('claim') }}" variant="primary" icon:trailing="chevron-right" class="h-12 rounded-full px-6 text-base">Join Our {{ number_format(config('lunar.capacity')) }} Founders List</flux:button>
            </div>
        </div>
    </section>

    {{-- New Year Combo Special: the full offer, right under the welcome --}}
    @php
        $gameEntry = (int) (\App\Services\Contest::packages()[1] ?? 2500);
        $comboMember = (int) round(((float) config('lunar.offerings.new-year-combo')) * 100);
        $comboTotal = $comboMember + $gameEntry;
        $regularMember = (int) round(((float) config('lunar.offerings.member')) * 100);
        $regularTotal = $regularMember + $gameEntry;
        $comboExpires = config('lunar.new_year_combo.expires');
    @endphp
    <section id="combo" aria-labelledby="combo-heading" class="mx-auto max-w-5xl scroll-mt-6 px-4 pb-16 sm:px-6" data-reveal>
        <div class="rounded-3xl border-2 border-gold bg-gradient-to-br from-[#2a1d05] via-panel to-[#0d1530] p-8 sm:p-10">
            <p class="font-mono text-xs uppercase tracking-[0.3em] text-gold">New Year Combo Special</p>
            <h2 id="combo-heading" class="mt-3 font-display text-4xl text-white sm:text-5xl">Join and play for ${{ number_format($comboTotal / 100) }}</h2>
            <p class="mt-4 text-lg leading-relaxed text-zinc-200">One payment gets you a Lunar Society membership through <strong class="text-white">{{ $comboExpires }}</strong> ({{ '$'.number_format($comboMember / 100) }}) and your first entry in the Virtual Moon Base Game ({{ '$'.number_format($gameEntry / 100) }}).</p>
            <div class="mt-6 grid gap-4 sm:grid-cols-3">
                <div class="rounded-2xl border border-gold/30 bg-ink/40 p-5 text-center"><p class="text-xs uppercase tracking-wide text-zinc-400">Combo price</p><p class="mt-1 font-display text-4xl text-gold">${{ number_format($comboTotal / 100) }}</p></div>
                <div class="rounded-2xl border border-white/10 bg-ink/40 p-5 text-center"><p class="text-xs uppercase tracking-wide text-zinc-400">Regular value</p><p class="mt-1 font-display text-4xl text-zinc-400 line-through decoration-gold/70">${{ number_format($regularTotal / 100) }}</p></div>
                <div class="rounded-2xl border border-emerald-400/30 bg-ink/40 p-5 text-center"><p class="text-xs uppercase tracking-wide text-zinc-400">You save</p><p class="mt-1 font-display text-4xl text-emerald-300">${{ number_format(($regularTotal - $comboTotal) / 100) }}</p></div>
            </div>
            <div class="mt-8 grid gap-6 md:grid-cols-2">
                <div>
                    <h3 class="text-lg font-semibold text-white">Membership requirements</h3>
                    <p class="mt-2 text-zinc-300">Only Lunar Society members can play. Already a member? Use your membership number. New? The combo makes you a member and enters you in the game in one step. Your membership is valid through {{ $comboExpires }}.</p>
                    <p class="mt-2 text-sm text-zinc-400">The combo is available from January 1, 2027. Until December 31 the December Holiday special applies.</p>
                </div>
                <div>
                    <h3 class="text-lg font-semibold text-white">How to register</h3>
                    <ol class="mt-2 list-decimal space-y-1 ps-5 text-zinc-300">
                        <li>Open the game page and tick "I am not a member yet".</li>
                        <li>Enter your name and email, and choose how you get your zone.</li>
                        <li>Pay securely by card.</li>
                        <li>We email your membership number and your zone.</li>
                    </ol>
                </div>
            </div>
            <div class="mt-8 flex flex-wrap gap-3">
                <a href="{{ route('moonbase') }}#play" class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-b from-gold-light to-gold px-6 py-3.5 font-bold text-ink shadow-lg shadow-gold/25 transition hover:brightness-110">Register and play <flux:icon.chevron-right class="size-5" /></a>
                <a href="{{ route('game') }}" class="inline-flex items-center gap-2 rounded-xl border border-gold/50 px-6 py-3.5 font-semibold text-gold-light transition hover:bg-gold/10">Full game details</a>
            </div>
        </div>
    </section>

    {{-- Hero, after Daniel's mock: copy on the left, the sharp plaque artwork on the right.
         Phones show the whole artwork above the copy instead. --}}
    <section class="relative isolate overflow-hidden">
        {{-- Desktop artwork. A background on a hidden element isn't downloaded on phones. --}}
        <div aria-hidden="true" class="absolute inset-y-0 right-0 -z-10 hidden w-[70%] lg:block">
            <div class="hero-drift size-full bg-cover bg-center [mask-image:linear-gradient(to_right,transparent,black_28%)]" style="background-image: url('{{ asset('images/hero.webp') }}?v={{ substr(md5_file(public_path('images/hero.webp')), 0, 8) }}')"></div>
            <div class="absolute inset-x-0 bottom-0 h-40 bg-gradient-to-b from-transparent to-ink"></div>
            <div class="absolute inset-x-0 top-0 h-20 bg-gradient-to-b from-ink/60 to-transparent"></div>
        </div>
        <div aria-hidden="true" class="absolute -left-40 top-10 -z-10 size-[36rem] rounded-full bg-gold/10 blur-3xl"></div>

        {{-- Phones and tablets: the whole artwork, uncropped, at its own aspect ratio (the box is
             sized to the image, so object-fill never stretches it). Drop a tall version in as
             public/images/hero-portrait.webp and it is used automatically. --}}
        @php
            $heroMobile = file_exists(public_path('images/hero-portrait.webp')) ? 'images/hero-portrait.webp' : 'images/hero.webp';
            [$heroW, $heroH] = getimagesize(public_path($heroMobile));
        @endphp
        <div class="relative isolate w-full overflow-hidden lg:hidden" style="aspect-ratio: {{ $heroW }} / {{ $heroH }}">
            <picture class="absolute inset-0 -z-10">
                <source media="(min-width: 1024px)" srcset="data:image/gif;base64,R0lGODlhAQABAAAAACH5BAEKAAEALAAAAAABAAEAAAICTAEAOw==">
                <img src="{{ asset($heroMobile) }}?v={{ substr(md5_file(public_path($heroMobile)), 0, 8) }}"
                    width="{{ $heroW }}" height="{{ $heroH }}"
                    alt="Artist's concept of the Lunar Society Network Founders Plaque on the Moon, with Earth rising behind it"
                    fetchpriority="high"
                    class="size-full object-fill">
            </picture>
            <div aria-hidden="true" class="absolute inset-x-0 bottom-0 h-1/4 bg-gradient-to-b from-transparent to-ink"></div>
            <p class="absolute bottom-2 right-3 font-mono text-[9px] uppercase tracking-[0.2em] text-zinc-300/80">Artist's concept</p>
        </div>

        <div id="hero-copy" class="mx-auto flex max-w-7xl scroll-mt-4 flex-col px-4 pb-20 pt-6 sm:px-6 lg:min-h-[65svh] lg:justify-center lg:pb-16 lg:pt-24">
            <div class="flex max-w-xl flex-col items-center text-center max-lg:mx-auto lg:items-start lg:text-left">
                <div aria-hidden="true" class="animate-rise flex w-full max-w-md items-center gap-3 text-gold">
                    <span class="h-px flex-1 bg-gradient-to-r from-transparent to-gold lg:from-gold/80"></span>
                    <flux:icon.star variant="solid" class="size-5" />
                    <span class="h-px flex-1 bg-gradient-to-l from-transparent to-gold"></span>
                </div>

                <h2 class="animate-rise mt-6 font-display leading-[0.98] drop-shadow-[0_2px_24px_rgba(0,0,0,0.7)]" style="--reveal-delay: 120ms">
                    <span class="block text-5xl text-white sm:text-6xl lg:text-7xl">Be Part of History</span>
                    <span class="text-gold-sheen mt-1 block pb-1 text-5xl text-gold sm:text-6xl lg:text-7xl">Join the Lunar Society Network</span>
                </h2>

                <p class="animate-rise mt-5 font-display text-2xl italic leading-snug text-zinc-100 sm:text-3xl" style="--reveal-delay: 260ms">
                    Support the journey to place a Founders Plaque on the Moon.
                </p>

                <div class="animate-rise mt-9" style="--reveal-delay: 380ms">
                    <flux:button href="{{ route('claim') }}" variant="primary" icon:trailing="chevron-right" class="animate-glow h-14 rounded-full px-8 text-lg font-semibold">
                        Register Today
                    </flux:button>
                </div>

                <ul class="animate-rise mt-10 grid w-full max-w-md grid-cols-3 divide-x divide-gold/30 text-sm text-zinc-100" style="--reveal-delay: 500ms">
                    @foreach ([
                        ['rocket-launch', 'A Lunar Vision'],
                        ['sparkles', 'Exclusive Collectibles'],
                        ['user-group', 'Prestigious Membership'],
                    ] as [$icon, $label])
                        <li class="flex flex-col items-center gap-2 px-2 text-center">
                            <flux:icon :icon="$icon" variant="solid" class="size-7 text-gold" />
                            <span class="leading-tight">{{ $label }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>

        <p class="absolute bottom-14 right-6 hidden font-mono text-[10px] uppercase tracking-[0.2em] text-zinc-300/80 lg:block">Artist's concept</p>

        {{-- Gold sweep along the bottom edge. --}}
        <svg aria-hidden="true" viewBox="0 0 1440 80" preserveAspectRatio="none" class="absolute inset-x-0 bottom-0 h-10 w-full sm:h-16">
            <defs>
                <linearGradient id="hero-sweep" x1="0" x2="1">
                    <stop offset="0" stop-color="#e8b84a" stop-opacity="0.15" />
                    <stop offset="0.45" stop-color="#f3d68a" />
                    <stop offset="1" stop-color="#e8b84a" stop-opacity="0.4" />
                </linearGradient>
            </defs>
            <path d="M0 64 C 360 20, 900 10, 1440 46 L1440 80 L0 80 Z" fill="var(--color-ink)" />
            <path d="M0 64 C 360 20, 900 10, 1440 46" fill="none" stroke="url(#hero-sweep)" stroke-width="3" />
        </svg>
    </section>

    <section class="mx-auto max-w-7xl px-4 sm:px-6" data-reveal>
        <livewire:slot-counter variant="stat" />
    </section>

    {{-- Press release headline, in the client's words. --}}
    <section aria-labelledby="press-heading" class="mx-auto mt-16 max-w-5xl px-4 text-center sm:px-6" data-reveal>
        <p class="eyebrow">Press release</p>
        <h2 id="press-heading" class="mt-4 font-display text-3xl leading-tight text-white sm:text-5xl">
            The National Lunar Society of America Launches Historic Founders Registry to Promote Intergalactic Peace Ahead of Upcoming Moon Base
        </h2>
        <p class="mt-5 font-mono text-xs uppercase tracking-[0.25em] text-gold">The National Lunar Society of America · www.TheLunarSociety.net</p>
    </section>

    {{-- The society --}}
    <section aria-labelledby="society-heading" class="mx-auto mt-24 max-w-7xl px-4 sm:px-6">
        <div class="grid gap-10 lg:grid-cols-[minmax(0,5fr)_minmax(0,7fr)] lg:gap-16">
            <div data-reveal>
                <p class="eyebrow">The Lunar Society Network</p>
                <h2 id="society-heading" class="mt-4 font-display text-5xl leading-[1.05] text-white">A society for the Moon base of the future</h2>
                <p class="mt-5 text-zinc-400">
                    Named in the spirit of the Lunar Society.
                </p>
            </div>
            <div class="space-y-5 text-lg leading-relaxed text-zinc-200" data-reveal style="--reveal-delay: 150ms">
                <p>
                    The Lunar Society Network is the home of the Society for the Future Establishment of the Trumpian Lunar International
                    Moon Base, a base we hope to see built in the years ahead. All visitors are welcome.
                </p>
                <p>
                    The society is led by Executive Director MJ Schultz, the creative voice behind the {{ config('lunar.podcast') }} podcast,
                    and an author, actor, writer and philanthropist. It pairs bold space advocacy with the momentum of today's return to the Moon.
                </p>
                <p>
                    We are officially seeking our 1,000 foundational MAGA community Trump supporters to back the Trumpian Moon Base agenda.
                    Secure your place in the registry today and you're not just watching history unfold, you're etching your name into it.
                    It also makes one of the most novel gifts of the holiday season.
                </p>

                <a href="{{ route('about') }}#story" class="hover-lift group !mt-8 flex items-center gap-4 rounded-2xl border border-white/10 bg-panel p-4 text-base">
                    @if (config('lunar.host_portrait'))
                        <img src="{{ asset(config('lunar.host_portrait')) }}" alt="" class="size-16 shrink-0 rounded-full object-cover">
                    @else
                        <span class="hatch grid size-16 shrink-0 place-items-center rounded-full border border-white/10"><x-moon-mark class="size-8" /></span>
                    @endif
                    <span class="min-w-0 flex-1">
                        <span class="block font-mono text-[11px] uppercase tracking-[0.2em] text-gold">Executive Director</span>
                        <span class="mt-1 block font-display text-2xl text-white">MJ Schultz</span>
                        <span class="block text-sm text-zinc-400">A space enthusiast since his teens. Read why he created the Lunar Society Network.</span>
                    </span>
                    <flux:icon.arrow-right variant="micro" class="size-5 shrink-0 text-zinc-500 transition group-hover:translate-x-1 group-hover:text-gold" />
                    <span class="sr-only">Read his story</span>
                </a>
            </div>
        </div>
    </section>

    {{-- The plaque pledge --}}
    <section aria-labelledby="pledge-heading" class="mx-auto mt-24 max-w-7xl px-4 sm:px-6">
        <div class="text-center" data-reveal>
            <p class="eyebrow">The Founder's Legacy</p>
            <h2 id="pledge-heading" class="mt-4 font-display text-5xl text-white">The Astronaut Plaque Pledge</h2>
            <p class="mx-auto mt-4 max-w-xl text-zinc-300">
                We are micro-funding a physical society plaque that we hope an astronaut will one day carry to the lunar surface.
                It is strictly limited to our first 1,000 founding members.
            </p>
        </div>
        <div class="mt-12 grid gap-6 md:grid-cols-3">
            @foreach ([
                ['Your name on the plaque', 'For '.$this->tiers->firstWhere('code', 'standard')?->priceLabel().', or '.$this->tiers->firstWhere('code', 'alpha')?->priceLabel().' for an Alpha slot, your name is permanently engraved on the official registry plaque, in Founder number order.'],
                ['The destination we aim for', "Our goal is the resource-rich lunar South Pole, within the boundaries of a future international Moon base. No such base exists yet, and no flight can be guaranteed."],
                ['The countdown to '.config('lunar.target_date_short'), 'MJ Schultz has set '.config('lunar.target_date').' as the society\'s target for installing the plaque. Permanent lunar bases are planned for the 2030s, so until one is ready, MJ Schultz keeps the plaque safe in the podcast studio.'],
            ] as $i => [$heading, $body])
                <div class="flex" data-reveal style="--reveal-delay: {{ $i * 140 }}ms">
                    <article class="panel hover-lift w-full p-6 sm:p-7">
                        <h3 class="font-display text-2xl text-white">{{ $heading }}</h3>
                        <p class="mt-3 text-sm leading-relaxed text-zinc-300">{{ $body }}</p>
                    </article>
                </div>
            @endforeach
        </div>
    </section>

    {{-- The plaque itself (facsimile); full view on /plaque --}}
    <section aria-labelledby="plaque-heading" class="mx-auto mt-24 max-w-7xl px-4 sm:px-6">
        <div class="grid items-center gap-10 overflow-hidden rounded-3xl border border-white/10 bg-gradient-to-br from-[#0f1a3a] via-panel to-[#1a1710] p-7 sm:p-12 lg:grid-cols-[minmax(0,5fr)_minmax(0,6fr)] lg:gap-16" data-reveal>
            <a href="{{ route('plaque') }}" class="group relative mx-auto block h-80 w-full max-w-sm overflow-hidden rounded-2xl ring-1 ring-white/15 shadow-2xl shadow-black/60 sm:h-[26rem]">
                <img src="{{ asset('images/plaque/founders-plaque.webp') }}" width="848" height="1264" loading="lazy"
                    alt="Facsimile of the Lunar Society Network Founders Plaque"
                    class="size-full object-cover object-top transition duration-700 group-hover:scale-105">
                <span class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-ink via-ink/80 to-transparent px-4 pb-4 pt-12 text-center text-sm font-medium text-gold">Tap to see the full plaque</span>
            </a>
            <div>
                <p class="eyebrow">Facsimile replica</p>
                <h2 id="plaque-heading" class="mt-4 font-display text-5xl leading-[1.05] text-white">The Founders Plaque</h2>
                <p class="mt-5 text-lg leading-relaxed text-zinc-300">
                    {{ config('lunar.plaque_size') }}, made of aerospace-grade 6061-T6 aluminum and laser engraved with the names of
                    {{ number_format(config('lunar.capacity')) }} founders, for the future Moon base.
                </p>
                <flux:button href="{{ route('plaque') }}" variant="primary" icon:trailing="arrow-right" class="mt-8 h-12 rounded-full px-7 text-base">View the full plaque</flux:button>
            </div>
        </div>
    </section>

    {{-- Tiers --}}
    <section id="tiers" aria-labelledby="tiers-heading" class="mx-auto mt-24 max-w-7xl scroll-mt-6 px-4 sm:px-6">
        <div class="text-center" data-reveal>
            <p class="eyebrow">Registered Founder memberships</p>
            <h2 id="tiers-heading" class="mt-4 font-display text-5xl text-white">Founders</h2>
            <p class="mx-auto mt-4 max-w-md text-zinc-300">Alpha Founder or Beta Founder. Founder numbers are assigned in order, and every name is laser engraved, one person per slot.</p>
        </div>
        <div class="mt-12 grid gap-6 md:grid-cols-2">
            @foreach ($this->tiers as $tier)
                {{-- Reveal on the wrapper, lift on the card, so the two transforms don't fight. --}}
                <div class="flex" data-reveal style="--reveal-delay: {{ $loop->index * 160 }}ms">
                    <x-tier-card :tier="$tier" class="hover-lift w-full" />
                </div>
            @endforeach
        </div>
    </section>

    {{-- What every Founder receives, the delivery notice, and board eligibility --}}
    <section aria-label="Founder gift package" class="mx-auto mt-8 grid max-w-7xl gap-6 px-4 sm:px-6 lg:grid-cols-2">
        <div class="panel p-7 sm:p-9" data-reveal>
            <p class="eyebrow">Your Founder gift package</p>
            <h3 class="mt-3 font-display text-3xl text-white">What every Founder receives</h3>
            <ul class="mt-5 space-y-3 text-zinc-200">
                @foreach (config('lunar.founder_package') as $item)
                    <li class="flex gap-3">
                        <span aria-hidden="true" class="mt-2 size-1.5 shrink-0 rotate-45 bg-gold"></span>
                        <span>{{ $item }}</span>
                    </li>
                @endforeach
            </ul>
            <p class="mt-5 text-sm text-zinc-400">Mailed in a {{ config('lunar.package_box_size') }} box.</p>
            <p class="mt-6 rounded-xl border border-gold/30 bg-gold/5 p-4 text-sm leading-relaxed text-zinc-200">
                <span class="font-semibold text-gold">Holiday Gift Delivery Notice:</span> {{ config('lunar.delivery_notice') }}
            </p>
        </div>

        <div class="panel p-7 sm:p-9" data-reveal style="--reveal-delay: 150ms">
            <p class="eyebrow">Original Founders and Board Members</p>
            <h3 class="mt-3 font-display text-3xl text-white">The first 50 positions</h3>
            <ul class="mt-5 space-y-3 text-zinc-200">
                @foreach ([
                    'The first 50 Founder positions (the Alpha Founders) will determine who is eligible for board membership.',
                    'MJ Schultz, aka Mr SuperTrump, occupies positions #001 to #005, at a 50% discount.',
                    'The Society hopes to secure a minimum of 250 initial paid registrations to fund its operations and growth.',
                ] as $item)
                    <li class="flex gap-3">
                        <span aria-hidden="true" class="mt-2 size-1.5 shrink-0 rotate-45 bg-gold"></span>
                        <span>{{ $item }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    {{-- Appreciative Contributions (separate from Founder memberships) --}}
    @if ($this->contributions->isNotEmpty())
        <section id="contribute" aria-labelledby="contribute-heading" class="mx-auto mt-24 max-w-7xl scroll-mt-6 px-4 sm:px-6">
            <div class="text-center" data-reveal>
                <p class="eyebrow">Membership</p>
                <h2 id="contribute-heading" class="mt-4 font-display text-5xl text-white">Be Part of <span class="text-gold">Something Bigger</span></h2>
                <p class="mx-auto mt-4 max-w-xl text-zinc-300"><span class="font-semibold text-white">Important:</span> these are separate from Registered Founder memberships and don't include a slot on the Founders Plaque.</p>
            </div>
            <div @class(['mt-12 grid gap-6 sm:grid-cols-2', 'lg:grid-cols-4' => $this->contributions->count() === 4, 'lg:grid-cols-3' => $this->contributions->count() !== 4])>
                @foreach ($this->contributions as $product)
                    <div class="flex" data-reveal style="--reveal-delay: {{ $loop->index * 120 }}ms">
                        <article class="panel hover-lift flex w-full flex-col p-6">
                            <span class="font-mono text-xs uppercase tracking-[0.2em] text-zinc-400">{{ $product->listTitle() ?? ($product->barter ? 'Trade associates' : 'Ships to you') }}</span>
                            <h3 class="mt-3 text-xl font-semibold text-white">
                                <a href="{{ route('souvenirs.show', $product) }}" class="transition hover:text-gold">{{ $product->name }}</a>
                            </h3>

                            @if ($product->barter || \App\Services\Registry::feeFor($product) > 0)
                                {{-- Total with breakdown in parens --}}
                                <p class="mt-2 flex items-baseline gap-2 font-display text-4xl text-white">
                                    ${{ number_format(($product->currentPriceCents() + \App\Services\Registry::processingFeeCents()) / 100) }}
                                    <span class="font-sans text-base font-normal text-zinc-400">({{ $product->priceLabel() }} + {{ \App\Services\Registry::processingFeeLabel() }})</span>
                                </p>
                            @else
                                <span class="mt-2 font-display text-4xl text-white">{{ $product->priceLabel() }}</span>
                            @endif

                            <p class="mt-4 text-sm leading-relaxed text-zinc-300">{{ \Illuminate\Support\Str::before($product->description, '.') }}.</p>

                            @if ($product->barter)
                                {{-- Red payment-split banner --}}
                                <div class="mt-4 rounded-lg bg-red-600/90 px-3.5 py-2.5 text-xs font-semibold text-white">
                                    {{ $product->priceLabel() }} Payment through Barter Sales, with an additional {{ \App\Services\Registry::processingFeeLabel() }} collected separately.
                                </div>
                            @elseif ($product->ships)
                                {{-- Yellow additional-fee banner --}}
                                <div class="mt-4 rounded-lg bg-amber-400 px-3.5 py-2.5 text-xs font-semibold text-zinc-950">
                                    Additional {{ \App\Services\Registry::processingFeeLabel() }}: {{ config('lunar.fee_note') }}
                                </div>
                            @endif

                            <div class="mt-auto pt-6">
                                <flux:button href="{{ route('souvenirs.show', $product) }}" variant="primary" icon:trailing="arrow-right" class="w-full">
                                    {{ $product->ctaLabel() }}
                                </flux:button>
                            </div>
                        </article>
                    </div>
                @endforeach
            </div>
            <div class="mt-8 text-center">
                <flux:button href="{{ route('souvenirs') }}" variant="ghost" icon:trailing="arrow-right">All options, 2027 fees, Luna Bucks and the shop</flux:button>
            </div>
            <p class="mt-6 text-center text-sm text-zinc-400">Paid securely by card through Stripe. Items that ship add {{ \App\Services\Registry::feeExplained() }}. The Lunar Society Network is a for-profit organization, so contributions are not tax-deductible. <a href="{{ route('supporters') }}" class="text-gold underline underline-offset-2">See the lists</a>.</p>
        </section>
    @endif

    {{-- How it works --}}
    <section aria-label="How it works" class="mx-auto mt-24 max-w-7xl px-4 sm:px-6">
        <ol class="panel grid divide-y divide-white/10 md:grid-cols-3 md:divide-x md:divide-y-0" data-reveal>
            @foreach ([
                ['Claim', 'Pick a tier and enter your name', 'Exactly as it should be engraved, max '.config('lunar.name_max_length').' characters.'],
                ['Engrave', '1,000 names, one plaque', 'Laser engraved in Founder number order on aerospace-grade aluminum.'],
                ['Follow', 'Follow the journey on the show', 'Every step toward the Moon is covered on '.config('lunar.podcast').'.'],
            ] as $i => [$label, $heading, $body])
                <li class="p-6">
                    <p class="eyebrow">{{ sprintf('%02d', $i + 1) }} · {{ $label }}</p>
                    <h3 class="mt-3 text-lg font-semibold text-white">{{ $heading }}</h3>
                    <p class="mt-2 text-sm text-zinc-400">{{ $body }}</p>
                </li>
            @endforeach
        </ol>
    </section>


    {{-- Peace in Space --}}
    <section aria-labelledby="peace-heading" class="mx-auto mt-24 max-w-4xl px-4 text-center sm:px-6" data-reveal>
        <p class="eyebrow">Galactic Peace</p>
        <h2 id="peace-heading" class="mt-4 font-display text-4xl text-white sm:text-5xl">Keep space <span class="text-gold">peaceful</span></h2>
        <p class="mx-auto mt-5 max-w-2xl text-lg leading-relaxed text-zinc-300">The Lunar Society was founded to foster peace in space and to speak up for no wars off Earth. Our planet has conflicts enough. Do you support keeping space peaceful and preventing hostilities beyond Earth? Stand with us and help build a community of people who do.</p>
        <div class="mt-8 flex flex-wrap justify-center gap-3">
            <a href="{{ route('souvenirs') }}" class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-b from-gold-light to-gold px-6 py-3.5 font-bold text-ink shadow-lg shadow-gold/25 transition hover:brightness-110">Join The Lunar Society <flux:icon.chevron-right class="size-5" /></a>
            <a href="{{ route('charter') }}" class="inline-flex items-center gap-2 rounded-xl border border-gold/50 px-6 py-3.5 font-semibold text-gold-light transition hover:bg-gold/10">Read our Charter</a>
        </div>
        <p class="mt-8 text-sm text-zinc-400">In the news: <a href="https://futurism.com/space/nasa-moon-base-military-protection" target="_blank" rel="noopener noreferrer" class="text-gold underline underline-offset-2">Futurism, "NASA Says Its Moon Base Will Need Military Protection"</a></p>
    </section>

    {{-- Fallen Astronauts Educational Fund --}}
    <section aria-labelledby="fund-heading" class="mx-auto mt-24 max-w-5xl px-4 text-center sm:px-6" data-reveal>
        <p class="eyebrow">Our charity project</p>
        <h2 id="fund-heading" class="mt-4 font-display text-4xl text-white sm:text-5xl">Support the Fallen Astronauts <span class="text-gold">Educational Fund</span></h2>
        <p class="mx-auto mt-5 max-w-2xl text-lg text-zinc-300">Help us support the educational future of children whose parents have made the ultimate sacrifice in the pursuit of space exploration.</p>
        <p class="mx-auto mt-4 max-w-2xl text-zinc-300">The Lunar Society is raising awareness and support for families of astronauts, helping preserve their parents' legacy while contributing toward their children's educational opportunities. Every contribution helps support this meaningful mission.</p>
        <div class="mt-8 flex flex-wrap items-center justify-center gap-4">
            @if (config('lunar.fund.donate_url'))
                <a href="{{ config('lunar.fund.donate_url') }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-b from-gold-light to-gold px-8 py-4 text-lg font-bold text-ink shadow-lg shadow-gold/20 transition hover:brightness-110">Donate now <flux:icon.arrow-top-right-on-square class="size-5" /></a>
            @endif
            <a href="{{ route('fund') }}" class="inline-flex items-center gap-2 rounded-xl border border-gold/50 px-6 py-4 font-semibold text-gold-light transition hover:bg-gold/10">Learn about the Fund <flux:icon.chevron-right class="size-5" /></a>
        </div>
    </section>

    {{-- Newsletter --}}
    <section aria-labelledby="newsletter-heading" class="mx-auto mt-24 max-w-7xl px-4 sm:px-6">
        <div class="grid gap-8 rounded-2xl border border-white/10 bg-gradient-to-br from-[#1a1710] via-panel to-[#0f1428] p-7 sm:p-12 lg:grid-cols-2" data-reveal>
            <div>
                <p class="eyebrow">Stay connected</p>
                <h2 id="newsletter-heading" class="mt-4 font-display text-4xl text-white sm:text-5xl">The Lunar Society Network newsletter</h2>
                <p class="mt-4 text-zinc-300">
                    The road to {{ config('lunar.target_date_short') }} is a long-term mission. Founders who opt in receive our newsletter
                    on Beehiiv to stay locked into the updates over the years. Unsubscribe anytime.
                </p>
            </div>
            <ul class="space-y-4 self-center text-zinc-200">
                @foreach ([
                    'Milestone updates on the Trumpian lunar roadmap',
                    'Behind-the-scenes insights directly from Mr SuperTrump',
                    'Analysis of global space agency developments and lunar surface surveys',
                ] as $item)
                    <li class="flex gap-3">
                        <span aria-hidden="true" class="mt-2 size-1.5 shrink-0 rotate-45 bg-gold"></span>
                        <span>{{ $item }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    {{-- Closer --}}
    <section class="mx-auto mt-24 max-w-3xl px-4 text-center sm:px-6" data-reveal>
        <p class="eyebrow">Secure your founding spot</p>
        <h2 class="mt-4 font-display text-5xl text-white">Claim 1 of the 1,000 founding spots before they're gone</h2>
        <p class="mx-auto mt-5 max-w-xl text-zinc-300">
            Join Executive Director MJ Schultz and space enthusiasts across the country. Put your name on the society plaque, get the
            newsletter, and tune in to the semi-monthly {{ config('lunar.podcast') }} podcast for roadmap updates.
        </p>
        <div class="mt-8 flex flex-col justify-center gap-3 sm:flex-row">
            <flux:button href="{{ route('claim') }}" variant="primary" icon:trailing="arrow-right" class="animate-glow h-12 px-6 text-base">Join the registry</flux:button>
            <flux:button href="#tiers" variant="outline" class="h-12 px-6 text-base">See what founders receive</flux:button>
        </div>
    </section>
</div>
