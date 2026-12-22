<?php

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Services\Registry;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Session;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Layout('layouts::site')] #[Title('Souvenir checkout')] class extends Component {
    #[Locked]
    public Product $product;

    // Kept in the session so a page reload doesn't wipe the form or the payment step.
    #[Session(key: 'souvenir.email')]
    public string $email = '';
    #[Session(key: 'souvenir.list_name')]
    public string $list_name = '';
    #[Session(key: 'souvenir.show_full_name')]
    public bool $show_full_name = false;
    #[Session(key: 'souvenir.consent_terms')]
    public bool $consent_terms = false;
    #[Session(key: 'souvenir.marketing_opt_in')]
    public bool $marketing_opt_in = false;

    // Miscellaneous purchase only: what it is and the amount quoted.
    #[Url]
    public string $category = '';
    public string $note = '';
    public string $amount = '';

    #[Locked]
    #[Session(key: 'souvenir.order')]
    public ?string $orderUuid = null;

    // January renewal: the December holiday membership being renewed (from the signed link).
    #[Locked]
    public ?int $renewsOrderId = null;

    public function mount(Product $product): void
    {
        abort_unless($product->isAvailable(), 404);
        $this->product = $product;

        if ($product->slug === 'holiday-renewal') {
            $renewing = Order::firstWhere('uuid', (string) session('renewal.order'));

            if (! $renewing?->canRenew()) {
                session()->flash('renewal_error', 'Please use the personal renewal link we emailed you, or ask for a new one below.');
                $this->redirectRoute('souvenirs');

                return;
            }

            $this->renewsOrderId = $renewing->id;
            $this->email = $this->email ?: $renewing->email;
            $this->list_name = $this->list_name ?: (string) $renewing->list_name;
            $this->show_full_name = $this->show_full_name || $renewing->show_full_name;
        }

        if (! array_key_exists($this->category, (array) config('lunar.misc_categories'))) {
            $this->category = '';
        }

        $order = $this->order;

        // Resume only a live hold for this product; start over once it's paid or lapsed.
        if ($order && ($order->product_id !== $product->id || $order->status !== OrderStatus::Pending || ! $order->hold_expires_at?->isFuture())) {
            if ($order->isPaid()) {
                $this->reset('email', 'list_name', 'show_full_name', 'consent_terms', 'marketing_opt_in');
            }

            $this->orderUuid = null;
            unset($this->order);
        }
    }

    #[Computed]
    public function order(): ?Order
    {
        return $this->orderUuid ? Order::firstWhere('uuid', $this->orderUuid) : null;
    }

    public function start(Registry $registry): void
    {
        $this->list_name = trim(preg_replace('/\s+/', ' ', $this->list_name));

        $this->validate([
            'email' => ['required', 'email:rfc', 'max:255'],
            'list_name' => $this->product->listing ? ['required', 'string', 'max:'.config('lunar.name_max_length')] : ['nullable'],
            'consent_terms' => ['accepted'],
            ...($this->product->isMisc() ? [
                'category' => ['required', Rule::in(array_keys((array) config('lunar.misc_categories')))],
                'note' => ['required', 'string', 'max:500'],
            ] : []),
            ...($this->product->isOpenAmount() ? [
                'amount' => ['required', 'numeric', 'decimal:0,2', 'min:'.$this->product->minAmount(), 'max:'.config('lunar.misc_max')],
            ] : []),
        ], [
            'list_name.required' => 'Please enter the name to show on the list.',
            'consent_terms.accepted' => 'Please agree to the Terms and the independence disclaimer.',
            'category.required' => 'Please choose what you are buying.',
            'note.required' => 'Please describe what you are paying for.',
            'amount.required' => $this->product->isMisc() ? 'Please enter the amount you were quoted.' : 'Please enter the amount you would like to give.',
            'amount.min' => 'The minimum is $'.$this->product->minAmount().'.',
        ]);

        $key = 'reserve:'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('email', 'Too many attempts from this connection. Please wait a few minutes.');

            return;
        }

        RateLimiter::hit($key, 600);

        if ($this->renewsOrderId && ! Order::find($this->renewsOrderId)?->canRenew()) {
            $this->addError('email', 'This membership has already been renewed for 2027.');

            return;
        }

        if ($this->product->isOpenAmount()) {
            $this->orderUuid = $registry->reserveMisc($this->product, [
                'email' => $this->email,
                'category' => $this->product->isMisc() ? $this->category : null,
                'note' => $this->product->isMisc() ? trim($this->note) : null,
                'amount_cents' => (int) round((float) $this->amount * 100),
                'marketing_opt_in' => $this->marketing_opt_in,
                'ip_address' => request()->ip(),
            ])->uuid;

            return;
        }

        $order = $registry->reserveSouvenir($this->product, [
            'email' => $this->email,
            'list_name' => $this->list_name,
            'show_full_name' => $this->show_full_name,
            'marketing_opt_in' => $this->marketing_opt_in,
            'ip_address' => request()->ip(),
            'renews_order_id' => $this->renewsOrderId,
        ]);
        $this->orderUuid = $order->uuid;

        // For the TikTok Pixel: the visitor has started checkout, with the product as content_id.
        $item = $order->trackingItem();
        $value = round($order->amount_cents / 100, 2);
        $this->dispatch('tiktok-initiate-checkout', params: ['content_type' => 'product', 'content_id' => $item['id'], 'content_name' => $item['name'], 'value' => $value, 'currency' => 'USD', 'contents' => [['content_id' => $item['id'], 'content_type' => 'product', 'content_name' => $item['name'], 'price' => $value, 'quantity' => 1]]]);
    }
}; ?>

<div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 sm:py-16">
    @if (config('lunar.tiktok_pixel_id') && app()->isProduction())
        <span hidden x-data @tiktok-initiate-checkout.window="window.ttq && ttq.track('InitiateCheckout', $event.detail.params)"></span>
    @endif
    @include('partials.tiktok-event', [
        'event' => 'ViewContent',
        'params' => ['content_type' => 'product', 'content_id' => $product->slug, 'content_name' => $product->name, 'value' => round($product->price_cents / 100, 2), 'currency' => 'USD', 'contents' => [['content_id' => $product->slug, 'content_type' => 'product', 'content_name' => $product->name, 'price' => round($product->price_cents / 100, 2), 'quantity' => 1]]],
    ])
    <a href="{{ route('souvenirs') }}" class="inline-flex items-center gap-2 text-sm text-zinc-400 hover:text-white">
        <flux:icon.arrow-left variant="micro" class="size-4" /> Back to Membership
    </a>

    <div class="mt-8 grid items-start gap-10 lg:grid-cols-2 lg:gap-16">
        <div class="animate-rise">
            @if ($product->image_path)
                <img src="{{ asset($product->image_path) }}" alt="{{ $product->name }}" class="aspect-square w-full rounded-3xl object-cover shadow-2xl shadow-black/60 ring-1 ring-white/15">
            @else
                <div class="rounded-3xl border border-white/10 bg-gradient-to-br from-panel via-[#121729] to-[#1a1710] p-8">
                    @if ($certificate = $product->certificate())
                        <x-certificate-preview :title="$certificate['title']" />
                        <p class="mt-4 text-center text-sm text-zinc-400">Your personalized certificate arrives by email as soon as your payment clears.</p>
                    @elseif ($badge = ['founding-donor' => ['gold', 'Founding Donor']][$product->slug] ?? null)
                        <x-membership-badge :variant="$badge[0]" :label="$badge[1]" class="mx-auto w-full max-w-xs" />
                    @elseif ($product->slug === 'follower')
                        <x-pebble-art class="mx-auto w-full max-w-md" />
                    @else
                        <x-logo-mark large class="mx-auto w-full max-w-sm" />
                    @endif
                </div>
            @endif
        </div>

        <div class="animate-rise" style="--reveal-delay: 120ms">
            <p class="eyebrow">{{ $product->tagline ?? 'Lunar Society Network collectible' }}</p>
            <h1 class="mt-4 font-display text-5xl leading-[1.02] text-white sm:text-6xl">{{ $product->name }}</h1>
            @if ($product->isMisc())
                <p class="mt-4 text-lg text-zinc-300">Pay the price you were quoted, by card through Stripe.</p>
            @elseif ($product->isOpenAmount())
                <p class="mt-4 font-display text-4xl text-white">From ${{ $product->minAmount() }}</p>
            @else
                <p class="mt-4 font-display text-4xl text-white">{{ $product->priceLabel() }}@if (\App\Services\Registry::feeFor($product) > 0) <span class="font-sans text-base text-zinc-400">+ {{ \App\Services\Registry::processingFeeLabel() }}</span>@endif</p>
            @endif
            @if (\App\Services\Registry::feeFor($product) > 0)
                <p class="mt-1 text-sm text-zinc-400">The {{ \App\Services\Registry::feeExplained() }}.</p>
            @endif
            @if ($product->barter)
                <p class="mt-3 rounded-lg border border-gold/30 bg-gold/5 p-3 text-sm text-zinc-200">
                    <span class="font-semibold text-gold">Two-step payment — total {{ '$'.number_format(($product->currentPriceCents() + \App\Services\Registry::processingFeeCents()) / 100) }}:</span>
                    the {{ $product->priceLabel() }} is paid through Barter Sales (outside this site), then the {{ \App\Services\Registry::processingFeeLabel() }} ({{ config('lunar.fee_note') }}) is collected separately here by card.
                </p>
            @endif

            @if ($product->description)
                <p class="mt-5 leading-relaxed text-zinc-300">{{ $product->description }}</p>
            @endif

            @if ($product->highlights)
                <p class="mt-7 font-mono text-xs uppercase tracking-[0.2em] text-zinc-400">What you get</p>
                <ul class="mt-3 space-y-3 text-zinc-100">
                    @foreach ($product->highlights as $item)
                        <li class="flex gap-3">
                            <span aria-hidden="true" class="mt-2 size-1.5 shrink-0 rotate-45 bg-gold"></span>
                            <span>{{ $item }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif

            @if (! $product->isOpenAmount())
            <p class="mt-6 text-sm text-zinc-400">
                Separate from Registered Founder memberships: this does not include a Founder slot or a name on the Founders Plaque.
                <a href="{{ route('claim') }}" class="text-gold underline underline-offset-2">Become a Founder</a>.
            </p>
            @endif
            @if ($product->slug === 'open-contribution')
                <div class="mt-6 space-y-2 rounded-lg border border-gold/30 bg-gold/5 p-4 text-sm text-zinc-200">
                    <p><span class="font-semibold text-gold">$10 and up:</span> our heartfelt thank-you by email.</p>
                    <p><span class="font-semibold text-gold">${{ number_format(config('lunar.lifetime_from_cents') / 100) }} and up:</span> Honorary Lifetime Membership with a certificate, and a package containing a Luna Dust sample, mailed to you. Stripe asks for your address.</p>
                    <p class="text-zinc-400">The Lunar Society Network is a for-profit organization, so contributions are not tax-deductible.</p>
                </div>
            @elseif ($product->isMisc())
                <p class="mt-6 text-sm text-zinc-400">We'll confirm the details and delivery with you by email. Stripe asks for a shipping address in case your purchase ships.</p>
            @elseif ($product->ships)
                <p class="mt-3 rounded-lg border border-gold/30 bg-gold/5 p-3 text-sm text-zinc-200">
                    <span class="font-semibold text-gold">Holiday Gift Delivery Notice:</span> {{ config('lunar.delivery_notice') }}
                    It ships to the address you give at checkout.
                </p>
            @else
                <p class="mt-2 text-sm text-zinc-400">Nothing is shipped. The Lunar Society Network is a for-profit organization, so contributions are not tax-deductible.</p>
            @endif

            <div class="panel mt-8 p-6">
                @if (! $this->order)
                    <form wire:submit="start" class="space-y-6" novalidate>
                        @if ($product->isMisc())
                            <flux:select wire:model="category" label="What are you buying?" placeholder="Choose one" required>
                                @foreach (config('lunar.misc_categories') as $key => $label)
                                    <flux:select.option value="{{ $key }}">{{ $label }}</flux:select.option>
                                @endforeach
                            </flux:select>
                            <flux:textarea wire:model="note" label="Details" description="The item, lot or quote you are paying for." rows="3" maxlength="500" required />
                        @endif
                        @if ($product->isOpenAmount())
                            <div x-data="{ amount: $wire.entangle('amount') }">
                                <flux:input wire:model="amount" x-model="amount" type="number" inputmode="decimal" step="0.01" min="{{ $product->minAmount() }}" max="{{ config('lunar.misc_max') }}" label="Amount (USD)" description="{{ $product->isMisc() ? 'The price you were quoted, in dollars.' : 'Any amount from $'.$product->minAmount().'.' }}" icon="currency-dollar" required />
                                @if (! $product->isMisc())
                                    <p x-show="Number(amount) * 100 >= {{ (int) config('lunar.lifetime_from_cents') }}" x-cloak class="mt-2 text-sm font-semibold text-gold">You'll become an Honorary Lifetime Member, with a Luna Dust package mailed to you!</p>
                                @endif
                            </div>
                        @endif

                        <flux:input wire:model="email" type="email" label="Email address" description="{{ $product->ships ? 'Your receipt and shipping updates are sent here.' : 'Your receipt is sent here.' }}" autocomplete="email" required />

                        @if ($product->listTitle())
                            <div class="space-y-3">
                                <flux:input wire:model="list_name" label="Name for our {{ $product->listTitle() }}" description="Shown as first name and last initial unless you tick the box below." maxlength="{{ config('lunar.name_max_length') }}" autocomplete="name" required />
                                <flux:field variant="inline">
                                    <flux:checkbox wire:model="show_full_name" />
                                    <flux:label class="!leading-snug">Show my full name on the list</flux:label>
                                </flux:field>
                            </div>
                        @endif

                        <flux:field variant="inline">
                            <flux:checkbox wire:model="consent_terms" />
                            <flux:label class="!leading-snug"><span class="block">
                                I have read and agree to the <a href="{{ route('terms') }}" target="_blank" class="text-gold underline underline-offset-2">Terms of Service</a>.
                                I understand and agree that this is an independent project unaffiliated with Donald J. Trump or any government agency, as detailed in the <a href="{{ route('disclaimer') }}" target="_blank" class="text-gold underline underline-offset-2">Disclaimer</a>.</span>
                            </flux:label>
                            <flux:error name="consent_terms" />
                        </flux:field>

                        <flux:field variant="inline">
                            <flux:checkbox wire:model="marketing_opt_in" />
                            <flux:label class="!leading-snug"><span class="block">{{ config('lunar.marketing_consent') }} <span class="text-zinc-400">(Optional)</span></span></flux:label>
                        </flux:field>

                        <flux:button type="submit" variant="primary" icon:trailing="arrow-right" class="h-12 w-full text-base">Continue to payment</flux:button>
                        <p class="flex items-center justify-center gap-2 text-xs text-zinc-400">
                            <flux:icon.lock-closed variant="micro" class="size-4" /> Secure checkout with Stripe{{ $product->ships ? ". You'll enter the shipping address there" : '' }}.
                        </p>
                    </form>
                @else
                    <x-stripe-pay-button :order="$this->order" class="animate-rise" />
                @endif
            </div>
        </div>
    </div>
</div>
