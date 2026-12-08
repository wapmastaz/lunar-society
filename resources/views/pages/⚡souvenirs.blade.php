<?php

use App\Mail\RenewalOffer;
use App\Models\Order;
use App\Models\Product;
use App\Models\Tier;
use App\Services\Registry;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::site')] #[Title('Membership')] class extends Component {
    public string $renewEmail = '';

    public bool $renewSent = false;

    /**
     * Re-send the personal January renewal link. Says the same thing whether or not the email matched.
     */
    public function sendRenewalLink(): void
    {
        $this->validate(['renewEmail' => ['required', 'email:rfc', 'max:255']], ['renewEmail.required' => 'Please enter the email you joined with.']);

        $key = 'renewal-link:'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('renewEmail', 'Too many attempts from this connection. Please wait a few minutes.');

            return;
        }

        RateLimiter::hit($key, 600);

        if (Product::renewalWindowOpen()) {
            Order::query()->paid()->where('email', trim($this->renewEmail))
                ->whereHas('product', fn ($q) => $q->where('slug', 'holiday-member'))
                ->get()
                ->filter(fn (Order $order) => $order->canRenew())
                ->each(fn (Order $order) => Mail::to($order->email)->queue(new RenewalOffer($order)));
        }

        $this->renewSent = true;
    }
    /**
     * @return \Illuminate\Support\Collection<string, Product>
     */
    #[Computed]
    public function products()
    {
        return Product::where('active', true)->orderBy('sort')->get()
            ->filter(fn (Product $p) => $p->isAvailable())
            ->keyBy('slug');
    }

    /**
     * Beta first, then Alpha, as on Dan's list.
     *
     * @return \Illuminate\Support\Collection<int, Tier>
     */
    #[Computed]
    public function tiers()
    {
        return Tier::orderBy('price_cents')->get();
    }

    /**
     * The 2027 fee table, with the quarter that is on sale today marked.
     *
     * @return array<int, array{label: string, range: string, price: string, current: bool}>
     */
    #[Computed]
    public function quarters(): array
    {
        $today = now('America/New_York')->toDateString();
        $dates = array_keys((array) config('lunar.member_price_schedule'));
        $rows = [];

        foreach ($dates as $i => $from) {
            $start = \Illuminate\Support\Carbon::parse($from);
            $end = isset($dates[$i + 1]) ? \Illuminate\Support\Carbon::parse($dates[$i + 1])->subDay() : $start->copy()->endOfYear();
            $rows[] = [
                'label' => 'Q'.($i + 1),
                'range' => $start->format('F j').' to '.$end->format('F j, Y'),
                'price' => '$'.number_format(config('lunar.member_price_schedule')[$from]),
                'current' => $today >= $from && $today <= $end->toDateString(),
            ];
        }

        return $rows;
    }
}; ?>

<div>
    @php
        $products = $this->products;
        $badges = [
            'founding-donor' => ['gold', 'Founding Donor'],
            'supporter' => ['silver', 'Contributor'],
            'member' => ['blue', 'Member'],
            'special-lunar-package' => ['gold', 'Lunar Package'],
        ];
        $holiday = $products->get('holiday-member');
        $member = $products->get('member');
        $misc = $products->get('misc');
        $fee = \App\Services\Registry::processingFeeLabel();
        $renewal = (int) config('lunar.holiday_offer.renewal_price');
        $fullPrice = (int) (config('lunar.member_price_schedule')['2027-01-01'] ?? 79);
    @endphp

    {{-- Hero over the moon horizon --}}
    <header class="relative isolate overflow-hidden border-b border-white/[0.06]">
        <div aria-hidden="true" class="absolute inset-0 -z-10 bg-cover bg-center opacity-60" style="background-image: url('{{ asset('images/hero.webp') }}')"></div>
        <div aria-hidden="true" class="absolute inset-0 -z-10 bg-gradient-to-b from-ink/70 via-ink/40 to-ink"></div>
        <div class="mx-auto max-w-4xl px-4 py-16 text-center sm:px-6 sm:py-24">
            <p class="eyebrow">Donation, Contribution and Membership Options</p>
            <h1 class="mt-4 font-display text-5xl text-white sm:text-7xl">Be Part of <span class="text-gold">Something Bigger</span></h1>
            <p class="mx-auto mt-4 max-w-2xl text-lg text-zinc-200 sm:text-xl">Support our mission for Galactic Peace and No Wars in Space</p>
        </div>
    </header>

    <div class="mx-auto max-w-5xl px-4 py-12 sm:px-6">
        @if (session('renewal_error'))
            <div class="mb-8 rounded-xl border border-amber-400/40 bg-amber-400/10 p-4 text-center text-amber-100" role="alert">{{ session('renewal_error') }}</div>
        @endif

        {{-- January renewal for December members --}}
        @if ($products->has('holiday-renewal'))
            <section id="renew" class="mb-12 rounded-3xl border-2 border-gold bg-gradient-to-br from-[#2a1d05] via-panel to-[#0d1530] p-8 text-center sm:p-10" data-reveal>
                <p class="font-mono text-xs uppercase tracking-[0.3em] text-gold">Special January Renewal Offer</p>
                <h2 class="mt-3 font-display text-4xl text-white sm:text-5xl">Joined in December?</h2>
                <p class="mt-4 text-lg text-zinc-100">Renew your membership for 2027 for only <span class="font-bold text-gold">${{ $renewal }}</span> instead of ${{ $fullPrice }}, saving ${{ $fullPrice - $renewal }}!</p>
                <p class="mt-2 text-zinc-300">We emailed your personal renewal link. Can't find it? Enter the email you joined with and we'll send it again.</p>
                @if ($renewSent)
                    <p class="mx-auto mt-6 max-w-md rounded-xl border border-gold/30 bg-gold/5 p-4 text-zinc-100">If that email joined in December, your renewal link is on its way. Please check your inbox and spam folder.</p>
                @else
                    <form wire:submit="sendRenewalLink" class="mx-auto mt-6 flex max-w-md flex-col gap-3 text-left sm:flex-row sm:items-start" novalidate>
                        <div class="flex-1">
                            <flux:input wire:model="renewEmail" type="email" placeholder="you@example.com" aria-label="Email you joined with" autocomplete="email" />
                            <flux:error name="renewEmail" />
                        </div>
                        <flux:button type="submit" variant="primary">Send my link</flux:button>
                    </form>
                @endif
            </section>
        @endif

        {{-- December holiday offer --}}
        @if ($holiday)
            <section class="relative mb-12 overflow-hidden rounded-3xl border-2 border-gold bg-gradient-to-br from-[#2a1d05] via-panel to-[#0d1530] p-8 text-center shadow-2xl shadow-gold/10 sm:p-10" data-reveal>
                <p class="font-mono text-xs uppercase tracking-[0.3em] text-gold">Special December Holiday Offer</p>
                <h2 class="mt-3 font-display text-4xl text-white sm:text-5xl">Special Holiday Offer!</h2>
                <p class="mt-4 text-xl text-zinc-100">Join The Lunar Society for only <span class="font-bold text-gold">{{ $holiday->priceLabel() }}</span> during December 2026!</p>
                <p class="mt-2 text-zinc-300">Enjoy all member benefits through December 31, 2026.</p>
                <div class="mx-auto mt-6 max-w-xl rounded-2xl border border-gold/30 bg-gold/5 p-4">
                    <p class="font-mono text-xs uppercase tracking-[0.2em] text-gold">Special January Renewal Offer</p>
                    <p class="mt-2 text-zinc-200">December members can renew their membership in January 2027 for only <span class="font-semibold text-white">${{ $renewal }}</span> instead of ${{ $fullPrice }}, saving ${{ $fullPrice - $renewal }}!</p>
                </div>
                <p class="mt-6 text-zinc-300">Join The Lunar Society and become part of our community.</p>
                <a href="{{ route('souvenirs.show', $holiday) }}" class="mt-6 inline-flex items-center gap-3 rounded-xl bg-gradient-to-b from-gold-light to-gold px-8 py-4 text-lg font-bold uppercase tracking-wide text-ink shadow-lg shadow-gold/30 transition hover:brightness-110">
                    Join Now – {{ $holiday->priceLabel() }}
                    <flux:icon.chevron-right class="size-5" />
                </a>
            </section>
        @endif

        <div class="space-y-6">
            @foreach (['founding-donor', 'supporter', 'member', 'special-lunar-package'] as $slug)
                @continue(! ($product = $products->get($slug)))
                @php $extraFee = \App\Services\Registry::feeFor($product) > 0; @endphp
                <x-membership-option
                    :badge="$badges[$slug][0]"
                    :badge-label="$badges[$slug][1]"
                    :name="$product->name"
                    :price="$extraFee ? '$'.number_format(($product->currentPriceCents() + \App\Services\Registry::processingFeeCents()) / 100) : $product->priceLabel()"
                    :price-note="$extraFee ? '('.$product->priceLabel().' + '.$fee.')' : null"
                    :description="\Illuminate\Support\Str::before($product->description, ' Nothing is shipped')"
                    :cta="$product->ctaLabel()"
                    :href="route('souvenirs.show', $product)"
                    data-reveal
                >
                    @if ($extraFee)
                        <div class="mt-4 rounded-lg bg-amber-400 px-3.5 py-2.5 text-xs font-semibold text-zinc-950">
                            Additional {{ $fee }}: {{ config('lunar.fee_note') }}
                        </div>
                    @endif
                    @if ($slug === 'member')
                        <p class="mt-3 text-sm text-zinc-400">The 2027 fee depends on the quarter you join in. <a href="#fees" class="text-gold underline underline-offset-2">See the 2027 fees</a>.</p>
                    @endif

                    @if ($certificate = $product->certificate())
                        <x-slot:after>
                            <div class="px-6 pb-8 sm:px-8">
                                <x-certificate-preview :title="$certificate['title']" class="mx-auto max-w-2xl" />
                            </div>
                        </x-slot:after>
                    @endif
                </x-membership-option>
            @endforeach

            @foreach ($this->tiers as $tier)
                <x-membership-option
                    badge="gold"
                    :badge-label="$tier->name"
                    :name="$tier->name"
                    :price="$tier->priceLabel()"
                    description="Includes one-year membership, a numbered Founder slot and your name engraved on the Founders Plaque, plus the Founder gift package."
                    :cta="$tier->isSoldOut() ? 'Sold out' : 'Become a '.$tier->name"
                    :href="route('claim', $tier->code)"
                    :disabled="$tier->isSoldOut()"
                    data-reveal
                >
                    <p class="mt-3 text-sm text-zinc-400">Founder slots {{ $tier->rangeLabel() }}, {{ number_format($tier->remaining()) }} left. Price {{ $tier->priceLabel() }} + {{ $fee }} ({{ config('lunar.fee_note') }}).</p>
                </x-membership-option>
            @endforeach

            @if ($misc)
                <x-membership-option
                    badge="silver"
                    badge-label="Lunar Shop"
                    name="Miscellaneous Purchases"
                    price="Any amount"
                    description="For moon lots and property, jewelry, space specimens and other Lunar Society products. Pay the price you were quoted by card."
                    cta="Make a Purchase"
                    :href="route('souvenirs.show', $misc)"
                    data-reveal
                />
            @endif
        </div>

        {{-- 2027 Membership fees --}}
        <section id="fees" class="mt-16 scroll-mt-24" data-reveal>
            <h2 class="text-center font-display text-4xl text-white sm:text-5xl">2027 Membership Fees</h2>
            <div class="mx-auto mt-8 grid max-w-4xl gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($this->quarters as $q)
                    <div @class(['panel p-5 text-center', 'border-2 border-gold' => $q['current'], 'border border-white/10' => ! $q['current']])>
                        <p class="font-mono text-xs uppercase tracking-[0.2em] text-gold">{{ $q['label'] }}</p>
                        <p class="mt-2 font-display text-4xl text-white">{{ $q['price'] }}</p>
                        <p class="mt-2 text-sm text-zinc-400">{{ $q['range'] }}</p>
                        @if ($q['current'])
                            <p class="mt-2 text-xs font-semibold uppercase tracking-wide text-gold">Current price</p>
                        @endif
                    </div>
                @endforeach
            </div>
            <p class="mx-auto mt-6 max-w-2xl text-center text-zinc-300">Membership fees are based on the quarter in which you join and cover the remaining calendar year.</p>
            @if ($member)
                <div class="mt-6 text-center">
                    <a href="{{ route('souvenirs.show', $member) }}" class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-b from-gold-light to-gold px-6 py-3 font-bold text-ink transition hover:brightness-110">
                        Join Now – {{ $member->priceLabel() }} <flux:icon.chevron-right class="size-5" />
                    </a>
                </div>
            @endif
        </section>

        {{-- Benefits and Luna Bucks --}}
        <div class="mt-16 grid gap-6 lg:grid-cols-2">
            <section class="panel border border-gold/30 p-6 sm:p-8" data-reveal>
                <h2 class="font-display text-3xl text-white">Membership Benefits</h2>
                <ul class="mt-5 space-y-3 text-zinc-200">
                    @foreach (config('lunar.member_benefits') as $benefit)
                        <li class="flex gap-3">
                            <span aria-hidden="true" class="mt-2 size-1.5 shrink-0 rotate-45 bg-gold"></span>
                            <span>{{ $benefit }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>
            <section class="panel border border-gold/30 p-6 sm:p-8" data-reveal>
                <h2 class="font-display text-3xl text-white">Luna <span class="text-gold">Bucks</span></h2>
                <p class="mt-5 leading-relaxed text-zinc-200">{{ config('lunar.luna_bucks') }}</p>
            </section>
        </div>

        {{-- Jewelry and other products --}}
        @if ($misc)
            @php
                $shop = [
                    ['jewelry', 'Out of This World Designer Space Jewelry Collection', 'Designer space jewelry, with member savings.'],
                    ['specimen', 'Space Specimens', 'Lunar and space specimens for collectors.'],
                    ['moon-lot', 'Moon Lots / Property', 'Your own piece of the Moon.'],
                    ['other', 'Other Products', 'Other Lunar Society products as they become available.'],
                ];
            @endphp
            <section id="shop" class="mt-16 scroll-mt-24" data-reveal>
                <h2 class="text-center font-display text-4xl text-white sm:text-5xl">Jewelry and Other Products</h2>
                <p class="mx-auto mt-3 max-w-2xl text-center text-zinc-300">Each has its own purchase option. Pay the price you were quoted, and we'll confirm the details with you by email.</p>
                <div class="mt-8 grid gap-5 sm:grid-cols-2">
                    @foreach ($shop as [$key, $title, $text])
                        <div class="panel flex flex-col border border-white/10 p-6">
                            <h3 class="text-xl font-semibold text-white">{{ $title }}</h3>
                            <p class="mt-2 flex-1 text-zinc-300">{{ $text }}</p>
                            <div class="mt-5 flex flex-wrap gap-3">
                                <a href="{{ route('souvenirs.show', $misc) }}?category={{ $key }}" class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-b from-gold-light to-gold px-5 py-2.5 font-bold text-ink transition hover:brightness-110">
                                    Buy <flux:icon.chevron-right class="size-4" />
                                </a>
                                @if ($key === 'jewelry' && config('lunar.jewelry_url'))
                                    <a href="{{ config('lunar.jewelry_url') }}" target="_blank" rel="noopener" class="inline-flex items-center rounded-xl border border-gold/40 px-5 py-2.5 font-semibold text-gold hover:bg-gold/10">See the collection</a>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endif

        <p class="mx-auto mt-12 max-w-2xl text-center text-sm text-zinc-400">
            Paid securely by card through Stripe. Donations, contributions and memberships other than Beta and Alpha Founder don't include a slot on the Founders Plaque.
            The Lunar Society Network is a for-profit organization, so contributions are not tax-deductible.
            <a href="{{ route('supporters') }}" class="text-gold underline underline-offset-2">See the lists</a>.
        </p>
    </div>
</div>
