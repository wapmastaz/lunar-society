<x-mail::message>
@if ($order->purchase_category)
# Thank you for your purchase!

Hi {{ $order->payer_first_name ?: 'there' }},

Your payment of {{ $order->amountLabel() }} for **{{ $order->categoryLabel() }}** is confirmed.

<x-mail::panel>
{{ $order->purchase_note }}
</x-mail::panel>

We'll be in touch by email to confirm the details and delivery.
@elseif ($order->product->ships)
# Thank you for your order!

Hi {{ $order->payer_first_name ?: 'there' }},

Thank you for your support of {{ config('lunar.brand') }}.

Your order for **{{ $order->product->name }}** ({{ $order->amountLabel() }}) is confirmed. It will be mailed to the address you gave at checkout.

@if ($order->product->barter)
The {{ $order->product->priceLabel() }} package price is paid as a Barter payment through Barter Sales. The {{ $order->amountLabel() }} paid by card covers {{ config('lunar.fee_note') }}.
@else
The {{ \App\Services\Registry::processingFeeLabel() }} fee covers {{ config('lunar.fee_note') }}.
@endif

@if ($order->product->highlights)
## What you'll receive

@foreach ($order->product->highlights as $item)
- {{ $item }}
@endforeach
@endif

<x-mail::panel>
**Holiday Gift Delivery Notice:** {{ config('lunar.delivery_notice') }}
</x-mail::panel>

@if ($order->product->listTitle() && $order->list_name)
**{{ $order->publicName() }}** will appear on our {{ $order->product->listTitle() }}: {{ route('supporters') }}
@endif

This is separate from Registered Founder memberships and does not include a slot on the Founders Plaque.
@else
# Thank you{{ $order->product->slug === 'founding-donor' ? ', Founding Donor' : '' }}!

Hi {{ $order->payer_first_name ?: 'there' }},

@if ($order->product->slug === 'open-contribution')
Thank you for your support of {{ config('lunar.brand') }}. Your contribution of **{{ $order->amountLabel() }}** is confirmed, and it means a great deal to us.
@else
Thank you for your support of {{ config('lunar.brand') }}. Your **{{ $order->product->name }}** contribution of {{ $order->amountLabel() }} is confirmed.
@endif

@if ($certificate = $order->certificate())
<x-mail::panel>
Your personalized gold **{{ $certificate['title'] }}** certificate is attached to this email. Print it, frame it, share it.
</x-mail::panel>
@endif

@if ($order->product->listTitle() && $order->list_name)
**{{ $order->publicName() }}** will appear on our {{ $order->product->listTitle() }}@if ($order->product->listing === 'boosters'), published on our site after {{ \App\Models\Product::donorListDates()['after'] }}@endif: {{ route('supporters') }}
@endif

@include('mail.partials.jewelry')

This is separate from Registered Founder memberships and does not include a slot on the Founders Plaque. The Lunar Society Network is a for-profit organization, so contributions are not tax-deductible.
@endif

Questions? Just reply to this email.

To the Moon and beyond,<br>
The Lunar Society Network team, {{ config('lunar.podcast') }}

<x-mail::subcopy>
{{ config('lunar.disclaimer') }}
</x-mail::subcopy>
</x-mail::message>
