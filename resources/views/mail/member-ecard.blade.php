<x-mail::message>
<div style="text-align: center; padding: 8px 0 4px;">
<img src="{{ asset('images/logo.webp') }}" alt="The Lunar Society Network" width="180" style="width: 180px; max-width: 60%; height: auto;">
</div>

<div style="text-align: center;">

# Welcome New Member!

**You are now a member of the Lunar Society Network.**

</div>

<x-mail::panel>
Dear {{ $order->greetingName() ?? ($order->payer_first_name ?: 'friend') }},

Thank you for your support of {{ config('lunar.brand') }}. You have joined a fellowship of thinkers, builders and dreamers who believe in Galactic Peace and No Wars in Space. We are glad to have you with us.
</x-mail::panel>

## What every New Member receives

- A personalized Lunar Society Network Members certificate (attached to this email)
- This welcome message
- Other special Lunar Society Network collectibles from our Space Jewelry Collection

@include('mail.partials.jewelry')

@if ($order->list_name)
**{{ $order->publicName() }}** will appear on our New Members list: {{ route('supporters') }}
@endif

<x-mail::button :url="route('charter')" color="primary">
Read our Founders Charter
</x-mail::button>

Your membership ({{ $order->amountLabel() }}) is separate from Registered Founder memberships: nothing is shipped, and it does not include a slot on the Founders Plaque. The Lunar Society Network is a for-profit organization, so contributions are not tax-deductible.

Questions? Just reply to this email.

To the Moon and beyond,<br>
{{ config('lunar.certificate_signatory.name') }}, {{ config('lunar.certificate_signatory.title') }}<br>
The Lunar Society Network, {{ config('lunar.podcast') }}

<x-mail::subcopy>
{{ config('lunar.disclaimer') }}
</x-mail::subcopy>
</x-mail::message>
