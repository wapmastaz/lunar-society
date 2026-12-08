@props([
    'badge' => 'gold',
    'badgeLabel' => '',
    'name',
    'price',
    'priceNote' => null,
    'description' => null,
    'cta',
    'href',
    'disabled' => false,
])

{{-- One row on the Membership page: medallion, name, gold price, text and a button. Extras go in the slot. --}}
<article {{ $attributes->merge(['class' => 'panel overflow-hidden border border-gold/30 transition hover:border-gold/60']) }}>
    <div class="flex flex-col gap-6 p-6 sm:flex-row sm:items-center sm:p-8">
        <x-membership-badge :variant="$badge" :label="$badgeLabel ?: $name" class="mx-auto size-28 shrink-0 sm:mx-0 sm:size-32" />

        <div class="min-w-0 flex-1 text-center sm:text-left">
            <h2 class="text-2xl font-semibold text-white sm:text-3xl">{{ $name }}</h2>
            <p class="mt-1 flex flex-wrap items-baseline justify-center gap-2 font-display text-5xl text-gold sm:justify-start">
                {{ $price }}
                @if ($priceNote)
                    <span class="font-sans text-sm font-normal text-zinc-400">{{ $priceNote }}</span>
                @endif
            </p>
            @if ($description)
                <p class="mt-3 max-w-xl text-zinc-300">{{ $description }}</p>
            @endif
            {{ $slot }}
        </div>

        <div class="shrink-0">
            @if ($disabled)
                <span class="flex w-full items-center justify-center rounded-xl border border-white/10 px-6 py-4 text-lg font-bold text-zinc-400 sm:w-56">{{ $cta }}</span>
            @else
                <a href="{{ $href }}" class="flex w-full items-center justify-center gap-3 rounded-xl bg-gradient-to-b from-gold-light to-gold px-6 py-4 text-lg font-bold text-ink shadow-lg shadow-gold/20 transition hover:brightness-110 sm:w-56">
                    <span class="text-center leading-tight">{{ $cta }}</span>
                    <flux:icon.chevron-right class="size-5 shrink-0" />
                </a>
            @endif
        </div>
    </div>

    {{ $after ?? '' }}
</article>
