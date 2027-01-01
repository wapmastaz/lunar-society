<?php

use App\Enums\OrderStatus;
use App\Exceptions\ContestException;
use App\Mail\ContestPlayerLink;
use App\Models\ContestPlayer;
use App\Models\Order;
use App\Services\Contest;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Session;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Layout('layouts::site')] #[Title('The Virtual Moon Base Game')] class extends Component {
    public bool $join = false;
    public string $memberNumber = '';
    public string $email = '';
    public string $fullName = '';
    public string $phone = '';
    public string $address = '';
    public string $gender = '';
    public string $age = '';
    public string $occupation = '';
    public ?int $quadrant = null;
    public bool $choose = false;
    public int $package = 1;
    public bool $acceptRules = false;
    public bool $marketingOptIn = false;

    #[Url(except: '')]
    public string $ref = '';

    #[Locked]
    #[Session(key: 'contest.order')]
    public ?string $orderUuid = null;

    public string $linkEmail = '';
    public bool $linkSent = false;

    public function mount(): void
    {
        // Keep the referral code for this visit even if they browse away and come back.
        if ($this->ref !== '') {
            session(['contest.ref' => $this->ref]);
        } else {
            $this->ref = (string) session('contest.ref', '');
        }

        $order = $this->order;

        if ($order && ($order->status !== OrderStatus::Pending || ! $order->holdIsActive())) {
            $this->orderUuid = null;
            unset($this->order);
        }
    }

    #[Computed]
    public function order(): ?Order
    {
        return $this->orderUuid ? Order::firstWhere('uuid', $this->orderUuid) : null;
    }

    public function totalCents(): int
    {
        return (Contest::packagePrice($this->package) ?? 0)
            + ($this->choose ? Contest::choiceFeeCents() : 0)
            + ($this->join ? (int) Contest::joinMembership()?->currentPriceCents() : 0);
    }

    public function start(Contest $contest): void
    {
        if (! Contest::isOpen()) {
            $this->addError('quadrant', 'The Moon Base Contest is not open for entries yet.');

            return;
        }

        $this->validate([
            'memberNumber' => $this->join ? ['nullable'] : ['required', 'string', 'max:20'],
            'email' => ['required', 'email:rfc', 'max:255'],
            'fullName' => ['required', 'string', 'min:2', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:500'],
            'gender' => ['nullable', 'string', 'max:40'],
            'age' => ['nullable', 'integer', 'min:18', 'max:120'],
            'occupation' => ['nullable', 'string', 'max:120'],
            'quadrant' => [$this->choose ? 'required' : 'nullable', 'integer', 'min:1', 'max:'.Contest::openQuadrants()],
            'package' => ['required', 'integer', Rule::in(array_keys(Contest::packages()))],
            'acceptRules' => ['accepted'],
        ], [
            'memberNumber.required' => 'Please enter your membership number, or tick "I am not a member yet".',
            'quadrant.required' => 'Please choose your first zone on the map.',
            'acceptRules.accepted' => 'Please confirm you have read and accept the official rules.',
            'age.min' => 'Players must be 18 or older.',
        ]);

        $key = 'contest:'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, 6)) {
            $this->addError('email', 'Too many attempts from this connection. Please wait a few minutes.');

            return;
        }

        RateLimiter::hit($key, 600);

        $member = null;

        if (! $this->join) {
            $member = $contest->findMember($this->memberNumber, $this->email);

            if (! $member) {
                $this->addError('memberNumber', 'We could not find that membership number with this email. Use the email you joined with, or tick "I am not a member yet".');

                return;
            }
        }

        try {
            $order = $contest->register([
                'member_order' => $member,
                'join' => $this->join,
                'full_name' => $this->fullName,
                'email' => $this->email,
                'phone' => $this->phone ?: null,
                'address' => $this->address ?: null,
                'gender' => $this->gender ?: null,
                'age' => $this->age !== '' ? (int) $this->age : null,
                'occupation' => $this->occupation ?: null,
                'quadrant' => $this->choose ? (int) $this->quadrant : null,
                'choose' => $this->choose,
                'package' => $this->package,
                'marketing_opt_in' => $this->marketingOptIn,
                'referral_code' => $this->ref ?: null,
                'ip_address' => request()->ip(),
            ]);
        } catch (ContestException $e) {
            $this->addError('quadrant', $e->getMessage());

            return;
        }

        $this->orderUuid = $order->uuid;
        unset($this->order);
    }

    public function startOver(): void
    {
        $this->orderUuid = null;
        unset($this->order);
    }

    public function sendLink(): void
    {
        $this->validate(['linkEmail' => ['required', 'email:rfc', 'max:255']]);

        $key = 'contest-link:'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('linkEmail', 'Too many attempts from this connection. Please wait a few minutes.');

            return;
        }

        RateLimiter::hit($key, 600);

        $players = ContestPlayer::query()->where('email', mb_strtolower(trim($this->linkEmail)))->get()
            ->filter(fn (ContestPlayer $p) => $p->isActive())->values();

        if ($players->isNotEmpty()) {
            Mail::to($players->first()->email)->queue(new ContestPlayerLink($players));
        }

        // Same answer either way, so the form can't be used to look up who plays.
        $this->linkSent = true;
    }
}; ?>

@php
    $open = \App\Services\Contest::isOpen();
    $packages = \App\Services\Contest::packages();
    $single = $packages[1] ?? 2500;
    $joinProduct = \App\Services\Contest::joinMembership();
    $fund = (int) config('contest.fund_per_selection_cents') / 100;
    $total = \App\Services\Contest::totalQuadrants();
@endphp

<div>
@if (! $open)
    {{-- Until the game opens: a short announcement only. Details, rules and prizes come later. --}}
    <section class="relative overflow-hidden bg-[radial-gradient(ellipse_at_top,_#1a2140_0%,_#070a12_65%)]">
        <div aria-hidden="true" class="pointer-events-none absolute inset-0">
            @foreach ([[8, 20, 0], [22, 70, 1.2], [40, 12, 0.6], [62, 30, 2], [78, 64, 0.3], [90, 18, 1.6], [12, 82, 2.4], [52, 86, 0.9]] as [$x, $y, $d])
                <span class="animate-twinkle absolute size-1 rounded-full bg-white" style="left: {{ $x }}%; top: {{ $y }}%; --twinkle-delay: {{ $d }}s"></span>
            @endforeach
        </div>
        <div class="relative mx-auto max-w-3xl px-4 py-24 text-center sm:px-6 sm:py-32">
            <x-moon-mark class="mx-auto size-28 shadow-2xl shadow-gold/20 sm:size-36" />
            <p class="eyebrow mt-10">Opens Soon</p>
            <h1 class="mt-4 font-display text-5xl leading-[1.05] text-white sm:text-7xl">The Virtual <span class="text-gold-sheen">Moon Base Game!</span></h1>
            <p class="mx-auto mt-6 max-w-2xl text-lg text-zinc-200 sm:text-xl">The Lunar Society is preparing an exciting new Virtual Moon Base Game, bringing participants together around the future of lunar exploration.</p>
            <p class="mx-auto mt-4 max-w-2xl text-lg text-zinc-300">Be part of an exciting experience inspired by humanity's vision for the Moon and the future of space.</p>
            <p class="mx-auto mt-4 max-w-2xl text-zinc-400">More details about participation, membership requirements, contest rules, and prizes will be announced soon.</p>
            <p class="mt-8 font-display text-3xl text-gold">Stay tuned for updates!</p>
            <a href="{{ route('souvenirs') }}" class="mt-10 inline-flex items-center gap-2 rounded-xl border border-gold/50 px-6 py-3 font-semibold text-gold-light transition hover:bg-gold/10">Explore Lunar Society memberships <flux:icon.chevron-right class="size-5" /></a>
        </div>
    </section>
@else
    <style>
        @keyframes mb-drift { from { transform: translateY(0) } 50% { transform: translateY(-10px) } to { transform: translateY(0) } }
        @media (prefers-reduced-motion: no-preference) { .mb-drift { animation: mb-drift 7s ease-in-out infinite } }
    </style>

    {{-- Hero --}}
    <header class="relative overflow-hidden border-b border-white/10 bg-[radial-gradient(ellipse_at_top,_#1a2140_0%,_#070a12_60%)]">
        <div aria-hidden="true" class="pointer-events-none absolute inset-0">
            @foreach ([[8, 20, 0], [22, 70, 1.2], [40, 12, 0.6], [62, 30, 2], [78, 64, 0.3], [90, 18, 1.6], [12, 82, 2.4], [52, 86, 0.9]] as [$x, $y, $d])
                <span class="animate-twinkle absolute size-1 rounded-full bg-white" style="left: {{ $x }}%; top: {{ $y }}%; --twinkle-delay: {{ $d }}s"></span>
            @endforeach
        </div>
        <div class="relative mx-auto grid max-w-6xl items-center gap-10 px-4 py-16 sm:px-6 sm:py-24 lg:grid-cols-[1.2fr_1fr]">
            <div class="text-center lg:text-left">
                <p class="eyebrow">For Members Only · The Virtual Moon Base Contest</p>
                <h1 class="mt-4 font-display text-5xl leading-[1.02] text-white sm:text-7xl">Win a Trip to<br><span class="text-gold-sheen">the Moon Base</span></h1>
                <p class="mt-5 max-w-xl text-lg text-zinc-200 sm:text-xl lg:max-w-none">Where will the first Moon Base be built? Get your numbered zones at the lunar South Pole. The player closest to the official site wins our Grand Prize.</p>
                <div class="mt-8 flex flex-wrap justify-center gap-3 lg:justify-start">
                    <a href="#play" class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-b from-gold-light to-gold px-7 py-3.5 text-lg font-bold text-ink shadow-lg shadow-gold/25 transition hover:brightness-110">
                        {{ $open ? 'Play now: $'.number_format($single / 100).' a zone' : 'Registration opens soon' }} <flux:icon.chevron-right class="size-5" />
                    </a>
                    <a href="#map" class="inline-flex items-center gap-2 rounded-xl border border-white/20 px-6 py-3.5 font-semibold text-white hover:bg-white/5">Explore the map</a>
                </div>
                <p class="mt-5 text-sm text-zinc-400">Zones are assigned by an electronic draw. Each zone can only be held by one player.</p>
            </div>
            <div class="mb-drift mx-auto w-full max-w-sm">
                <x-moon-mark class="aspect-square w-full shadow-2xl shadow-gold/20" />
            </div>
        </div>
    </header>

    <div class="mx-auto max-w-6xl space-y-20 px-4 py-16 sm:px-6">
        @if (session('payment_error'))
            <div class="rounded-xl border border-amber-400/40 bg-amber-400/10 p-4 text-center text-amber-100" role="alert">{{ session('payment_error') }}</div>
        @endif

        {{-- How it works --}}
        <section aria-labelledby="how-heading" data-reveal>
            <h2 id="how-heading" class="text-center font-display text-4xl text-white sm:text-5xl">How it works</h2>
            <ol class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ([
                    ['Be a member', 'Enter your Lunar Society membership number. Not a member yet? Join and play in one step.'],
                    ['Get your zones', 'Explore our South Pole perimeter: '.number_format($total).' numbered zones. An electronic draw assigns yours, or add $'.number_format(\App\Services\Contest::choiceFeeCents() / 100).' to pick the ones you think are closest to the future Moon Base.'],
                    ['Get confirmed', 'Pay securely by card, watch your draw, and receive your player status, confirmation number and next steps.'],
                    ['Win', 'When the official Moon Base site is designated, the player with the closest zone wins.'],
                ] as $i => [$title, $text])
                    <li class="panel p-6">
                        <span class="grid size-10 place-items-center rounded-full bg-gold font-display text-xl text-ink">{{ $i + 1 }}</span>
                        <h3 class="mt-4 text-lg font-semibold text-white">{{ $title }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-zinc-300">{{ $text }}</p>
                    </li>
                @endforeach
            </ol>
            <p class="mx-auto mt-6 max-w-2xl text-center text-sm text-zinc-300">Membership in The Lunar Society is required to play. Not a member yet? Tick "I am not a member yet" on the form below and join with your entry.</p>
            <p class="mx-auto mt-3 max-w-2xl text-center text-sm text-zinc-400">The Lunar Society stands for peace in space and no wars off Earth. In the news: <a href="https://futurism.com/space/nasa-moon-base-military-protection" target="_blank" rel="noopener noreferrer" class="text-gold underline underline-offset-2">Futurism, "NASA Says Its Moon Base Will Need Military Protection"</a></p>
        </section>

        {{-- The electronic draw --}}
        <section id="draw" aria-labelledby="draw-heading" class="scroll-mt-24" data-reveal>
            <h2 id="draw-heading" class="text-center font-display text-4xl text-white sm:text-5xl">How your zone is assigned</h2>
            <div class="mt-10 grid items-center gap-10 lg:grid-cols-2">
                <div><x-zone-draw-steps /></div>
                <x-zone-draw demo />
            </div>
        </section>

        {{-- Prizes --}}
        <section aria-labelledby="prize-heading" class="rounded-3xl border-2 border-gold bg-gradient-to-br from-[#2a1d05] via-panel to-[#0d1530] p-8 sm:p-12" data-reveal>
            <p class="font-mono text-xs uppercase tracking-[0.3em] text-gold">The Prizes</p>
            <h2 id="prize-heading" class="mt-3 font-display text-4xl text-white sm:text-5xl">Win the greatest trip experience ever</h2>
            <div class="mt-8 grid gap-5 md:grid-cols-3">
                @foreach (config('contest.prizes') as $prize)
                    <div class="rounded-2xl border border-gold/30 bg-ink/40 p-6">
                        <h3 class="text-lg font-semibold text-gold-light">{{ $prize['title'] }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-zinc-200">{{ $prize['text'] }}</p>
                    </div>
                @endforeach
            </div>
            <p class="mt-6 text-sm text-zinc-400">Final prize details, values and conditions are set out in the <a href="{{ route('moonbase.rules') }}" class="text-gold underline underline-offset-2">official rules</a>.</p>
        </section>

        {{-- Map --}}
        <section id="map" aria-labelledby="map-heading" class="scroll-mt-24" data-reveal>
            <div class="text-center">
                <h2 id="map-heading" class="font-display text-4xl text-white sm:text-5xl">The contest map</h2>
                <p class="mx-auto mt-3 max-w-2xl text-zinc-300">Start with the whole Moon, zoom into our perimeter at the lunar South Pole, then explore its {{ number_format($total) }} numbered zones and see which are still available.</p>
            </div>
            <dl class="mx-auto mt-8 grid max-w-3xl grid-cols-3 gap-3 text-center">
                <div class="panel px-3 py-4"><dt class="text-xs uppercase tracking-wide text-zinc-400">Total area</dt><dd class="font-display text-2xl text-gold sm:text-3xl">{{ number_format((int) config('contest.acres')) }} acres</dd></div>
                <div class="panel px-3 py-4"><dt class="text-xs uppercase tracking-wide text-zinc-400">Zones</dt><dd class="font-display text-2xl text-white sm:text-3xl">{{ number_format($total) }}</dd></div>
                <div class="panel px-3 py-4"><dt class="text-xs uppercase tracking-wide text-zinc-400">Each zone</dt><dd class="font-display text-2xl text-white sm:text-3xl">about {{ number_format(\App\Services\Contest::acresPerQuadrant()) }} acres</dd></div>
            </dl>
            <ol class="mx-auto mt-8 grid max-w-3xl gap-3 text-sm text-zinc-300 sm:grid-cols-3">
                <li class="panel p-4"><strong class="block text-white">1. View the Moon</strong> Tap the Moon to fly in to its South Pole.</li>
                <li class="panel p-4"><strong class="block text-white">2. See the perimeter</strong> The gold square is our proposed Moon Base perimeter.</li>
                <li class="panel p-4"><strong class="block text-white">3. Explore the zones</strong> Zoom in to read the numbers. Red zones are taken.</li>
            </ol>
            <x-moon-map class="mx-auto mt-6 max-w-3xl" :selectable="$open && ! $this->order" model="quadrant" :selected="$quadrant" />
        </section>

        {{-- Packages --}}
        <section aria-labelledby="packages-heading" data-reveal>
            <div class="text-center">
                <h2 id="packages-heading" class="font-display text-4xl text-white sm:text-5xl">Choose your package</h2>
                <p class="mx-auto mt-3 max-w-2xl text-zinc-300">Prepay for several zones and save. The electronic draw assigns them all at once, or you can add the choice fee and pick them yourself. ${{ $fund }} of every selection goes to our <a href="{{ route('fund') }}" class="text-gold underline underline-offset-2">Fallen Astronauts Educational Fund</a>.</p>
            </div>
            <div class="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($packages as $n => $cents)
                    @php $save = \App\Services\Contest::packageSavings($n); @endphp
                    <div @class(['panel relative p-6 text-center', 'border-2 !border-gold' => $n === 100])>
                        @if ($save > 0)
                            <span class="absolute right-3 top-3 rounded-full bg-emerald-500/15 px-2.5 py-1 text-xs font-semibold text-emerald-300">Save ${{ number_format($save / 100) }}</span>
                        @endif
                        <p class="font-mono text-xs uppercase tracking-[0.2em] text-zinc-400">{{ $n }} {{ str('selection')->plural($n) }}</p>
                        <p class="mt-2 font-display text-5xl text-white">${{ number_format($cents / 100) }}</p>
                        <p class="mt-1 text-sm text-zinc-400">{{ $n > 1 ? '$'.rtrim(rtrim(number_format($cents / $n / 100, 2), '0'), '.').' per zone' : 'Standard entry' }}</p>
                    </div>
                @endforeach
            </div>
            <div class="mx-auto mt-8 max-w-2xl text-center text-sm text-zinc-300">
                <p class="font-semibold text-white">Hold more zones, give more to the Fund.</p>
                <p class="mt-2">Every zone you hold gives you another chance in the game, and ${{ $fund }} of each one supports the children of our fallen astronauts. The 100-zone package saves $1,000 compared with 100 single entries. Each zone is yours alone, and the prize is shared only if players tie.</p>
                <p class="mt-2 text-zinc-400">Packages are prepaid and open to members of The National Lunar Society in good standing. Entry fees are refunded only if fewer than the minimum number of players join. Prizes are reported on a 1099 where required.</p>
            </div>
        </section>

        {{-- Register --}}
        <section id="play" aria-labelledby="play-heading" class="scroll-mt-24" data-reveal>
            <div class="mx-auto max-w-3xl">
                <h2 id="play-heading" class="text-center font-display text-4xl text-white sm:text-5xl">{{ $open ? 'Register and play' : 'Registration opens soon' }}</h2>

                @if ($this->order)
                    <div class="panel mt-8 p-6 sm:p-8">
                        @if ($this->order->contest_choice_cents > 0)
                            <p class="text-lg text-zinc-100">Your zone <span class="font-mono font-bold text-gold">{{ $this->order->contestPlayer?->selections()->where('order_id', $this->order->id)->first()?->label() }}</span> is held for you while you pay.</p>
                        @else
                            <p class="text-lg text-zinc-100">Your {{ str('zone')->plural((int) $this->order->contest_selections) }} will be drawn at random from the available zones. Once your payment is confirmed, you watch the numbers stop on {{ $this->order->contest_selections > 1 ? 'them' : 'it' }}.</p>
                        @endif
                        <dl class="mt-4 space-y-1 rounded-xl border border-white/10 p-4 text-sm text-zinc-200">
                            @if ($this->order->contestMembership)
                                <div class="flex justify-between"><dt>{{ $this->order->contestMembership->name }}</dt><dd>${{ number_format($this->order->contest_membership_cents / 100, 2) }}</dd></div>
                            @endif
                            <div class="flex justify-between"><dt>Moon Base Contest: {{ $this->order->contest_selections }} {{ str('selection')->plural((int) $this->order->contest_selections) }}</dt><dd>${{ number_format(($this->order->contestCents() - $this->order->contest_choice_cents) / 100, 2) }}</dd></div>
                            @if ($this->order->contest_choice_cents > 0)
                                <div class="flex justify-between"><dt>Choose your own zones</dt><dd>${{ number_format($this->order->contest_choice_cents / 100, 2) }}</dd></div>
                            @endif
                            <div class="flex justify-between border-t border-white/10 pt-1 font-semibold text-white"><dt>Total</dt><dd>{{ $this->order->amountLabel() }}</dd></div>
                        </dl>
                        <x-contest-what-you-receive class="mt-6" />
                        <x-stripe-pay-button :order="$this->order" class="mt-6" />
                        <button type="button" wire:click="startOver" class="mt-4 w-full text-center text-sm text-zinc-400 underline underline-offset-2 hover:text-white">Start over</button>
                    </div>
                @else
                    <p class="mx-auto mt-4 max-w-2xl text-center text-sm text-zinc-300">Enter your membership (or join with your entry), choose how you get your zones, then pay by card. <a href="{{ route('game') }}" class="text-gold underline underline-offset-2">How registration works</a></p>
                    <x-contest-what-you-receive class="mt-8" />
                    <form wire:submit="start" class="panel mt-6 space-y-6 p-6 sm:p-8" novalidate>
                        <div class="space-y-3">
                            <flux:field variant="inline">
                                <flux:checkbox wire:model.live="join" />
                                <flux:label class="!leading-snug">I am not a member yet: join The Lunar Society with my entry{{ $joinProduct ? ' ('.$joinProduct->name.', '.$joinProduct->priceLabel().')' : '' }}</flux:label>
                            </flux:field>
                            @unless ($join)
                                <flux:input wire:model="memberNumber" label="Membership number" description="On your welcome email, for example LSN-000123. Use the email you joined with below." placeholder="LSN-000123" required />
                            @endunless
                        </div>

                        <div class="grid gap-5 sm:grid-cols-2">
                            <flux:input wire:model="fullName" label="Full name" autocomplete="name" required />
                            <flux:input wire:model="email" type="email" label="Email address" autocomplete="email" required />
                        </div>

                        <fieldset>
                            <legend class="text-sm font-medium text-white">Your zones</legend>
                            <div class="mt-2 grid gap-3 sm:grid-cols-2">
                                <label @class(['cursor-pointer rounded-xl border p-4 transition', 'border-gold bg-gold/10' => ! $choose, 'border-white/15 hover:border-white/30' => $choose])>
                                    <input type="radio" wire:model.live="choose" value="0" class="sr-only">
                                    <span class="block font-semibold text-white">Electronic draw: included</span>
                                    <span class="mt-1 block text-sm text-zinc-300">The system draws your zones from the available numbers, and you watch them come up after you pay.</span>
                                </label>
                                <label @class(['cursor-pointer rounded-xl border p-4 transition', 'border-gold bg-gold/10' => $choose, 'border-white/15 hover:border-white/30' => ! $choose])>
                                    <input type="radio" wire:model.live="choose" value="1" class="sr-only">
                                    <span class="block font-semibold text-white">I will choose: +${{ number_format(\App\Services\Contest::choiceFeeCents() / 100) }}</span>
                                    <span class="mt-1 block text-sm text-zinc-300">Pick your own zones on the map. One fee covers your whole order.</span>
                                </label>
                            </div>
                        </fieldset>

                        @if ($choose)
                            <div>
                                <flux:input wire:model.live="quadrant" type="number" min="1" max="{{ \App\Services\Contest::openQuadrants() }}" label="Your first zone" description="Click an available zone on the map above, or type its number. You pick the rest on your player page after paying." icon="map-pin" required />
                            </div>
                        @endif

                        <fieldset>
                            <legend class="text-sm font-medium text-white">Package</legend>
                            <div class="mt-2 grid grid-cols-2 gap-3 sm:grid-cols-3">
                                @foreach ($packages as $n => $cents)
                                    <label @class(['cursor-pointer rounded-xl border p-3 text-center transition', 'border-gold bg-gold/10' => $package === $n, 'border-white/15 hover:border-white/30' => $package !== $n])>
                                        <input type="radio" wire:model.live="package" value="{{ $n }}" class="sr-only">
                                        <span class="block font-semibold text-white">{{ $n }} {{ str('selection')->plural($n) }}</span>
                                        <span class="block text-sm text-zinc-300">${{ number_format($cents / 100) }}</span>
                                    </label>
                                @endforeach
                            </div>
                            <flux:error name="package" />
                        </fieldset>

                        <details class="rounded-xl border border-white/10 p-4">
                            <summary class="cursor-pointer text-sm font-semibold text-zinc-200">Tell us more about you (optional)</summary>
                            <div class="mt-4 grid gap-5 sm:grid-cols-2">
                                <flux:input wire:model="address" label="Location or address" autocomplete="street-address" />
                                <flux:input wire:model="phone" type="tel" label="Phone" autocomplete="tel" />
                                <flux:select wire:model="gender" label="Gender" placeholder="Prefer not to say">
                                    <flux:select.option value="female">Female</flux:select.option>
                                    <flux:select.option value="male">Male</flux:select.option>
                                    <flux:select.option value="other">Other</flux:select.option>
                                </flux:select>
                                <flux:input wire:model="age" type="number" min="18" max="120" label="Age" />
                                <flux:input wire:model="occupation" label="Occupation" class="sm:col-span-2" />
                            </div>
                        </details>

                        @if ($ref !== '')
                            <p class="text-sm text-zinc-400">Referred by a friend (code {{ $ref }}).</p>
                        @endif

                        <flux:field variant="inline">
                            <flux:checkbox wire:model="acceptRules" />
                            <flux:label class="!leading-snug"><span class="block">I have read and accept the <a href="{{ route('moonbase.rules') }}" target="_blank" class="text-gold underline underline-offset-2">official contest rules</a>. I understand my zone picks are final and I want to participate.</span></flux:label>
                            <flux:error name="acceptRules" />
                        </flux:field>

                        <flux:field variant="inline">
                            <flux:checkbox wire:model="marketingOptIn" />
                            <flux:label class="!leading-snug"><span class="block">{{ config('lunar.marketing_consent') }} <span class="text-zinc-400">(Optional)</span></span></flux:label>
                        </flux:field>

                        <div class="rounded-xl border border-gold/30 bg-gold/5 p-4 text-sm text-zinc-200">
                            <div class="flex justify-between font-semibold text-white"><span>Total</span><span>${{ number_format($this->totalCents() / 100, 2) }}</span></div>
                            <p class="mt-1 text-zinc-400">
                                @if ($join && $joinProduct){{ $joinProduct->name }} {{ $joinProduct->priceLabel() }} + @endif{{ $package }} {{ str('selection')->plural($package) }} ${{ number_format((\App\Services\Contest::packagePrice($package) ?? 0) / 100) }}@if ($choose) + choose your zones ${{ number_format(\App\Services\Contest::choiceFeeCents() / 100) }}@endif
                            </p>
                        </div>

                        <flux:button type="submit" variant="primary" icon:trailing="arrow-right" class="h-12 w-full text-base">Continue to payment</flux:button>
                    </form>
                @endif

                {{-- Returning players --}}
                <div class="mt-10 rounded-2xl border border-white/10 p-6 text-center">
                    <h3 class="text-lg font-semibold text-white">Already playing?</h3>
                    <p class="mt-1 text-sm text-zinc-300">Enter your email and we'll send a link to your player page, where you can see and pick your zones.</p>
                    @if ($linkSent)
                        <p class="mx-auto mt-4 max-w-md rounded-xl border border-gold/30 bg-gold/5 p-4 text-zinc-100">If that email has a contest entry, your link is on its way. Please check your inbox and spam folder.</p>
                    @else
                        <form wire:submit="sendLink" class="mx-auto mt-4 flex max-w-md flex-col gap-3 text-left sm:flex-row sm:items-start" novalidate>
                            <div class="flex-1">
                                <flux:input wire:model="linkEmail" type="email" placeholder="you@example.com" aria-label="Email you entered with" autocomplete="email" />
                                <flux:error name="linkEmail" />
                            </div>
                            <flux:button type="submit">Send my link</flux:button>
                        </form>
                    @endif
                </div>
            </div>
        </section>

        {{-- FAQ --}}
        <section aria-labelledby="faq-heading" class="mx-auto max-w-3xl" data-reveal>
            <h2 id="faq-heading" class="text-center font-display text-4xl text-white sm:text-5xl">Questions and answers</h2>
            <div class="mt-8 divide-y divide-white/10 rounded-2xl border border-white/10">
                @foreach (config('contest.faq') as $item)
                    <details class="group p-5">
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-4 font-semibold text-white">
                            {{ $item['q'] }}
                            <flux:icon.chevron-down class="size-5 shrink-0 text-gold transition group-open:rotate-180" />
                        </summary>
                        <p class="mt-3 leading-relaxed text-zinc-300">{{ $item['a'] }}</p>
                    </details>
                @endforeach
            </div>
        </section>

        <p class="mx-auto max-w-3xl text-center text-xs leading-relaxed text-zinc-500">
            The Lunar Society is the sole sponsor of the Virtual Moon Base Contest. The contest is not affiliated with, sponsored or endorsed by NASA or any other government agency, and no endorsement is implied. Entries close {{ \App\Services\Contest::closesAt()->format('F j, Y') }}. Void where prohibited. See the <a href="{{ route('moonbase.rules') }}" class="underline underline-offset-2">official rules</a>.
        </p>
    </div>
@endif
</div>
