<?php

use App\Models\Product;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Layout('layouts::site')] #[Title('Membership')] class extends Component {
    #[Computed]
    public function products()
    {
        return Product::where('active', true)->orderBy('sort')->orderBy('price_cents')->get();
    }
}; ?>

<div>
    @php
        $badges = ['founding-donor' => 'gold', 'supporter' => 'silver', 'member' => 'blue'];
        $badgeLabels = ['founding-donor' => 'Founding Donor', 'supporter' => 'Supporter', 'member' => 'New Member'];
    @endphp

    {{-- Hero over the moon horizon --}}
    <header class="relative isolate overflow-hidden border-b border-white/[0.06]">
        <div aria-hidden="true" class="absolute inset-0 -z-10 bg-cover bg-center opacity-60" style="background-image: url('{{ asset('images/hero.webp') }}')"></div>
        <div aria-hidden="true" class="absolute inset-0 -z-10 bg-gradient-to-b from-ink/70 via-ink/40 to-ink"></div>
        <div class="mx-auto max-w-4xl px-4 py-16 text-center sm:px-6 sm:py-24">
            <p class="eyebrow">Membership</p>
            <h1 class="mt-4 font-display text-5xl text-white sm:text-7xl">Be Part of <span class="text-gold">Something Bigger</span></h1>
            <p class="mx-auto mt-4 max-w-2xl text-lg text-zinc-200 sm:text-xl">Support our mission for Galactic Peace and No Wars in Space</p>
        </div>
    </header>

    <div class="mx-auto max-w-5xl px-4 py-12 sm:px-6">
        @if ($this->products->isEmpty())
            <p class="text-center text-zinc-400">Memberships open soon.</p>
        @else
            <div class="space-y-6">
                @foreach ($this->products as $product)
                    <article class="panel overflow-hidden border border-gold/30 transition hover:border-gold/60" data-reveal style="--reveal-delay: {{ $loop->index * 100 }}ms">
                        <div class="flex flex-col gap-6 p-6 sm:flex-row sm:items-center sm:p-8">
                            <x-membership-badge :variant="$badges[$product->slug] ?? 'gold'" :label="$badgeLabels[$product->slug] ?? $product->name" class="mx-auto size-28 shrink-0 sm:mx-0 sm:size-32" />

                            <div class="min-w-0 flex-1 text-center sm:text-left">
                                <h2 class="text-2xl font-semibold text-white sm:text-3xl">{{ $product->name }}</h2>
                                @if ($product->barter || $product->ships)
                                    <p class="mt-1 flex flex-wrap items-baseline justify-center gap-2 font-display text-5xl text-gold sm:justify-start">
                                        ${{ number_format(($product->price_cents + \App\Services\Registry::processingFeeCents()) / 100) }}
                                        <span class="font-sans text-sm font-normal text-zinc-400">({{ $product->priceLabel() }} + {{ \App\Services\Registry::processingFeeLabel() }})</span>
                                    </p>
                                @else
                                    <p class="mt-1 font-display text-5xl text-gold sm:text-6xl">{{ $product->priceLabel() }}</p>
                                @endif
                                @if ($product->description)
                                    <p class="mt-3 max-w-xl text-zinc-300">{{ \Illuminate\Support\Str::before($product->description, ' Nothing is shipped') }}</p>
                                @endif

                                @if ($product->barter)
                                    <div class="mt-4 rounded-lg bg-red-600/90 px-3.5 py-2.5 text-xs font-semibold text-white">
                                        {{ $product->priceLabel() }} Payment through Barter Sales, with an additional {{ \App\Services\Registry::processingFeeLabel() }} collected separately.
                                    </div>
                                @elseif ($product->ships)
                                    <div class="mt-4 rounded-lg bg-amber-400 px-3.5 py-2.5 text-xs font-semibold text-zinc-950">
                                        Additional {{ \App\Services\Registry::processingFeeLabel() }}: {{ config('lunar.fee_note') }}
                                    </div>
                                @endif
                            </div>

                            <div class="shrink-0">
                                <a href="{{ route('souvenirs.show', $product) }}" class="flex w-full items-center justify-center gap-3 rounded-xl bg-gradient-to-b from-gold-light to-gold px-6 py-4 text-lg font-bold text-ink shadow-lg shadow-gold/20 transition hover:brightness-110 sm:w-56">
                                    <span class="text-center leading-tight">{{ $product->ctaLabel() }}</span>
                                    <flux:icon.chevron-right class="size-5 shrink-0" />
                                </a>
                            </div>
                        </div>

                        @if ($certificate = $product->certificate())
                            <div class="px-6 pb-8 sm:px-8">
                                <x-certificate-preview :title="$certificate['title']" class="mx-auto max-w-2xl" />
                            </div>
                        @endif
                    </article>
                @endforeach
            </div>

            <p class="mx-auto mt-10 max-w-2xl text-center text-sm text-zinc-400">
                Paid securely by card through Stripe. Memberships are separate from Registered Founder memberships and don't include a slot on the Founders Plaque.
                The Lunar Society Network is a for-profit organization, so contributions are not tax-deductible.
                <a href="{{ route('supporters') }}" class="text-gold underline underline-offset-2">See the lists</a>.
            </p>
        @endif
    </div>
</div>
