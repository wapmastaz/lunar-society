@php
    $price = (int) config('lunar.holiday_offer.renewal_price');
    $until = \Illuminate\Support\Carbon::parse(config('lunar.holiday_offer.renew_until'))->format('F j, Y');
@endphp
<x-mail::message>
<div style="text-align: center; padding: 8px 0 4px;">
<img src="{{ asset('images/logo.webp') }}" alt="The Lunar Society Network" width="180" style="width: 180px; max-width: 60%; height: auto;">
</div>

# Special January Renewal Offer

Dear {{ $order->greetingName() ?? 'friend' }},

Thank you for joining The Lunar Society in December. As a December member, you can renew your membership for the full 2027 calendar year for only **${{ $price }}** instead of $79, saving ${{ 79 - $price }}!

<x-mail::button :url="$order->renewalUrl()" color="primary">
Renew Now – ${{ $price }}
</x-mail::button>

This personal link works until {{ $until }}.

## Your 2027 membership includes

- A personalized Lunar Society Network Members certificate for 2027
@foreach (config('lunar.member_benefits') as $benefit)
- {{ $benefit }}
@endforeach

**Luna Bucks:** {{ config('lunar.luna_bucks') }}

Questions? Just reply to this email.

To the Moon and beyond,<br>
{{ config('lunar.certificate_signatory.name') }}, {{ config('lunar.certificate_signatory.title') }}<br>
The Lunar Society Network, {{ config('lunar.podcast') }}

<x-mail::subcopy>
{{ config('lunar.disclaimer') }}
</x-mail::subcopy>
</x-mail::message>
