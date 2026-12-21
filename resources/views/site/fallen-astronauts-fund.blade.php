@php
    $fund = config('lunar.fund');
@endphp
<x-layouts::site title="Fallen Astronauts Educational Fund">
    <div class="mx-auto max-w-4xl px-4 py-14 sm:px-6 sm:py-20">
        <div class="text-center" data-reveal>
            <p class="eyebrow">Our charity project</p>
            <h1 class="mt-4 font-display text-5xl leading-[1.05] text-white sm:text-7xl">Fallen Astronauts<br><span class="text-gold">Educational Fund</span></h1>
            <p class="mx-auto mt-5 max-w-2xl text-lg text-zinc-300">Honoring those who gave their lives in the exploration of space, by helping the next generation learn and reach for the stars.</p>
        </div>

        <div class="mt-14 grid gap-5 sm:grid-cols-3" data-reveal>
            <div class="panel border border-gold/30 p-6 text-center">
                <p class="font-display text-5xl text-gold">{{ $fund['share_percent'] }}%</p>
                <p class="mt-2 text-zinc-300">of The Lunar Society's net income is set aside for the Fund.</p>
            </div>
            <div class="panel border border-gold/30 p-6 text-center">
                <p class="font-display text-5xl text-gold">${{ number_format($fund['account_threshold']) }}</p>
                <p class="mt-2 text-zinc-300">Once it reaches this amount, it is placed into a separate account.</p>
            </div>
            <div class="panel border border-gold/30 p-6 text-center">
                <p class="font-display text-5xl text-gold">${{ number_format($fund['plateau']) }}</p>
                <p class="mt-2 text-zinc-300">Exceeding ${{ number_format($fund['plateau']) }} in net income marks our first plateau.</p>
            </div>
        </div>

        <div class="mt-14 space-y-5 text-lg leading-relaxed text-zinc-300" data-reveal>
            <h2 class="font-display text-3xl text-white">How the Fund works</h2>
            <p>At this time, The Lunar Society is putting aside {{ $fund['share_percent'] }}% of its net income for the Fallen Astronauts Educational Fund. Once the set-aside reaches ${{ number_format($fund['account_threshold']) }}, it will be placed into a separate account.</p>
            <p>When we exceed ${{ number_format($fund['plateau']) }} in net income, we will have reached our first plateau. Registering our 50 Alpha Founding Members (50 x $214 = $10,700) is a big step on the way there.</p>
            <p>Every contribution helps. The flat {{ \App\Services\Registry::processingFeeLabel() }} fee on Founder memberships and items that ship includes $5 for the Fund, and our Luna Bucks Holiday Special gives ${{ config('lunar.luna_bucks_offer.fund_share') }} of every purchase.</p>
            <p>We will share more about our charity project as it grows. In time, we expect it to become a 501(c)(3) nonprofit organization.</p>
        </div>

        <div class="mt-14 space-y-5 text-lg leading-relaxed text-zinc-300" data-reveal>
            <h2 class="font-display text-3xl text-white">Why we created it</h2>
            <p>The Lunar Society is raising money for the Fallen Astronauts Educational Fund. It would support the children of astronauts who die on future space missions with school, help keep their parents' memories and achievements alive, and cover other needs not met by other benefits.</p>
            <h2 class="pt-4 font-display text-3xl text-white">How you can contribute</h2>
            <p>You can give directly through our fundraiser, even a small gift helps build support for the next generation. You can also share the fundraiser with friends who care about space exploration, or support the Fund through our memberships and contributions.</p>
        </div>

        @if ($fund['donate_url'])
            <div class="mt-10 text-center" data-reveal>
                <a href="{{ $fund['donate_url'] }}" target="_blank" rel="noopener" class="inline-flex items-center gap-3 rounded-xl bg-gradient-to-b from-gold-light to-gold px-8 py-4 text-lg font-bold text-ink shadow-lg shadow-gold/20 transition hover:brightness-110">
                    Donate now <flux:icon.arrow-top-right-on-square class="size-5" />
                </a>
                <p class="mt-3 text-sm text-zinc-400">Opens our fundraiser page in a new tab.</p>
            </div>
        @endif

        <div class="mt-12 text-center" data-reveal>
            <a href="{{ route('souvenirs') }}" class="inline-flex items-center gap-3 rounded-xl bg-gradient-to-b from-gold-light to-gold px-8 py-4 text-lg font-bold text-ink shadow-lg shadow-gold/20 transition hover:brightness-110">
                Support the Fund: see our contributions <flux:icon.chevron-right class="size-5" />
            </a>
            <p class="mx-auto mt-6 max-w-2xl text-sm text-zinc-400">The Lunar Society Network is a for-profit organization, and the Fund is not yet a registered charity, so contributions are not tax-deductible.</p>
        </div>
    </div>
</x-layouts::site>
