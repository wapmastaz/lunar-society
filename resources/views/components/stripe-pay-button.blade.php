@props(['order', 'label' => 'Pay securely'])

{{-- Sends the buyer to Stripe's hosted Checkout page for this order. --}}
<div {{ $attributes }}>
    @if (session('payment_error'))
        <p role="alert" class="mb-4 rounded-lg bg-red-500/15 p-3 text-sm text-red-200">{{ session('payment_error') }}</p>
    @endif

    <form method="POST" action="{{ route('checkout.start', $order) }}" x-data="{ sending: false }" @submit="sending = true">
        @csrf
        <flux:button type="submit" variant="primary" icon="lock-closed" class="h-12 w-full text-base" x-bind:disabled="sending">
            <span x-show="!sending">{{ $label }} {{ $order->amountLabel() }}</span>
            <span x-show="sending" x-cloak>Opening secure payment…</span>
        </flux:button>
    </form>

    <p class="mt-3 flex items-center justify-center gap-2 text-xs text-zinc-400">
        <flux:icon.credit-card variant="micro" class="size-4" />
        Card, Apple Pay or Google Pay on Stripe's secure page. We never see or store your card details.
    </p>
</div>
