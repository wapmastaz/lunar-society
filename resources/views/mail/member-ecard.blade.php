<x-mail::message>
<div style="text-align: center; padding: 8px 0 4px;">
<img src="{{ asset('images/logo.webp') }}" alt="The Lunar Society Network" width="180" style="width: 180px; max-width: 60%; height: auto;">
</div>

<div style="text-align: center;">

@if ($order->isLifetime())
# Welcome, Honorary Lifetime Member!

**Thank you for your generous contribution of {{ $order->amountLabel() }}.**
@else
# Welcome New Member!

**You are now a member of the Lunar Society Network.**
@endif

</div>

<x-mail::panel>
Dear {{ $order->greetingName() ?? ($order->payer_first_name ?: 'friend') }},

Thank you for your support of {{ config('lunar.brand') }}. You have joined a fellowship of thinkers, builders and dreamers who believe in Galactic Peace and No Wars in Space. We are glad to have you with us.
@if ($order->member_number)

**Your membership number: {{ $order->memberNumberLabel() }}**. Keep it handy: you need it to enter members-only games like our [Moon Base Contest]({{ route('moonbase') }}).
@endif
</x-mail::panel>

## What every New Member receives

- A personalized Lunar Society Network Members certificate (attached to this email)
- This welcome message
@foreach (config('lunar.member_benefits') as $benefit)
- {{ $benefit }}
@endforeach

@if ($order->product->slug === 'luna-bucks')
<x-mail::panel>
**Your {{ number_format((int) config('lunar.luna_bucks_offer.bucks')) }} Luna Bucks** ({{ $order->lunaSerialLabel() }}) are attached to this email as a PDF. They are redeemable within The Lunar Society's Out of This World Space Jewelry Collection, for members only. Your FREE 2026-27 annual membership is included, and ${{ config('lunar.luna_bucks_offer.fund_share') }} of your purchase goes to our [Fallen Astronauts Educational Fund]({{ route('fund') }}).
</x-mail::panel>
@elseif ($order->product->slug === 'moon-acreage')
<x-mail::panel>
**Your four lots of lunar acreage:** we will email you the verified information on your lots personally. Please keep an eye on your inbox.
</x-mail::panel>
@elseif ($order->isLifetime())
<x-mail::panel>
Your **Honorary Lifetime Member** certificate is attached. A package containing a **Luna Dust sample** will be mailed to the address you gave at checkout.
</x-mail::panel>
@elseif ($order->product->slug === 'holiday-member')
<x-mail::panel>
Your December Holiday Membership includes all member benefits through December 31, 2026. In January 2027 you can renew for only **${{ config('lunar.holiday_offer.renewal_price') }}** instead of $79. We'll email you how.
</x-mail::panel>
@elseif ($order->product->ships)
## Your Special Lunar Package

Your vial of lunar meteorite dust and its certificate of authenticity will be mailed to the address you gave at checkout. The {{ \App\Services\Registry::processingFeeLabel() }} fee covers {{ config('lunar.fee_note') }}.

<x-mail::panel>
**Holiday Gift Delivery Notice:** {{ config('lunar.delivery_notice') }}
</x-mail::panel>
@endif

**Luna Bucks:** {{ config('lunar.luna_bucks') }}

@include('mail.partials.jewelry')

@if ($order->list_name)
**{{ $order->publicName() }}** will appear on our New Members list: {{ route('supporters') }}
@endif

<x-mail::button :url="route('charter')" color="primary">
Read our Founders Charter
</x-mail::button>

Your {{ $order->isLifetime() ? 'contribution' : 'membership' }} ({{ $order->amountLabel() }}) is separate from Registered Founder memberships{{ $order->needsShipping() ? ' and' : ': nothing is shipped, and it' }} does not include a slot on the Founders Plaque. The Lunar Society Network is a for-profit organization, so contributions are not tax-deductible.

Questions? Just reply to this email.

To the Moon and beyond,<br>
{{ config('lunar.certificate_signatory.name') }}, {{ config('lunar.certificate_signatory.title') }}<br>
The Lunar Society Network, {{ config('lunar.podcast') }}

<x-mail::subcopy>
{{ config('lunar.disclaimer') }}
</x-mail::subcopy>
</x-mail::message>
