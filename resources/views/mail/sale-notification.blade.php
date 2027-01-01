<x-mail::message>
# New payment: {{ $order->classLabel() }}

A payment just came in and has been sorted into its class automatically. The buyer has been sent their confirmation email.

- **Class:** {{ $order->classLabel() }}@if ($order->slotLabel()) (Founder {{ $order->slotLabel() }})@endif
- **Paid:** {{ $order->amountLabel() }}@if ($order->processing_fee_cents > 0) (includes the ${{ number_format($order->processing_fee_cents / 100) }} fee: {{ config('lunar.fee_note') }})@endif
@if ($order->product?->barter)
- **Barter Sales:** {{ $order->product->priceLabel() }} still to be collected through Barter Sales
@endif
@if ($order->isLifetime())
- **Honorary Lifetime Member:** mail the Luna Dust package to the Stripe shipping address
@endif
@if ($order->product?->slug === 'moon-acreage')
- **Moon Acreage:** email the buyer their four lots' verified information
@endif
@if ($order->isContest())
- **Moon Base Contest:** {{ $order->contest_selections }} {{ str('selection')->plural((int) $order->contest_selections) }}, ${{ number_format($order->contestCents() / 100, 2) }} (${{ number_format($order->contest_selections * config('contest.fund_per_selection_cents') / 100) }} to the Fund)
@endif
@if ($order->confirmationNumber())
- **Confirmation number:** {{ $order->confirmationNumber() }}
@endif
@if ($order->memberNumberLabel())
- **Membership number:** {{ $order->memberNumberLabel() }}
@endif
@if ($order->lunaSerialLabel())
- **Luna Bucks serial:** {{ $order->lunaSerialLabel() }}
@endif
@if ($order->purchase_category)
- **Purchase:** {{ $order->categoryLabel() }}
- **Details:** {{ $order->purchase_note }}
@endif
@if ($order->plaque_name)
- **Name for the plaque:** {{ $order->plaque_name }}
@endif
@if ($order->list_name)
- **Name for the {{ $order->product?->listTitle() }}:** {{ $order->list_name }}
@endif
- **Buyer:** {{ $order->buyer_name ?: trim($order->payer_first_name.' '.$order->payer_last_name) ?: '·' }}
- **Email:** {{ $order->email }}
@if ($order->phone)
- **Phone:** {{ $order->phone }}
@endif
- **Payment id:** {{ $order->stripe_payment_intent_id ?? $order->paypal_capture_id ?? '·' }}

<x-mail::button :url="route('admin.orders')">
Open the orders
</x-mail::button>
</x-mail::message>
