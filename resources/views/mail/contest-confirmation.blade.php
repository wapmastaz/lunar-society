@php($player = $order->contestPlayer)
@php($picked = $player->selections()->where('order_id', $order->id)->where('status', 'confirmed')->get())
<x-mail::message>
<div style="text-align: center; padding: 8px 0 4px;">
<img src="{{ asset('images/logo.webp') }}" alt="The Lunar Society Network" width="180" style="width: 180px; max-width: 60%; height: auto;">
</div>

# Congratulations!

Dear {{ \Illuminate\Support\Str::before($player->full_name, ' ') ?: 'player' }},

Your registration and payment are confirmed. You are now officially a player in one of the most unique games in the world: the **Virtual Moon Base Contest**. Hold the zone closest to where the official Moon Base will be built, and you could win our Grand Prize.

<x-mail::panel>
**Player status:** Confirmed player<br>
**Confirmation number:** {{ $order->confirmationNumber() }} (quote it if you contact us about this entry)<br>
**Your entry:** {{ $order->contest_selections }} {{ str('selection')->plural((int) $order->contest_selections) }} ({{ '$'.number_format($order->contestCents() / 100, 2) }})<br>
**Your membership number:** {{ $player->memberNumberLabel() ?? $order->memberNumberLabel() }} (keep it, you will need it to play again)<br>
@if ($order->contestMembership?->slug === 'new-year-combo')
**Membership valid through:** {{ config('lunar.new_year_combo.expires') }}<br>
@endif
@if ($picked->isNotEmpty())
**Your zone{{ $picked->count() > 1 ? 's' : '' }}:** {{ $picked->map->label()->implode(', ') }}<br>
@endif
**Selections left to pick:** {{ $player->credits() }}
</x-mail::panel>

@if ($order->contestMembership)
## Welcome to The Lunar Society

Your **{{ $order->contestMembership->name }}** ({{ '$'.number_format($order->contest_membership_cents / 100, 2) }}) is active, and your personalized Members certificate is attached.
@if ($order->isHolidayMember())
In January 2027 you can renew for only **${{ config('lunar.holiday_offer.renewal_price') }}** instead of $79. We'll email you how.
@endif
@endif

## What happens next

1. **Your zone{{ $order->contest_selections > 1 ? 's' : '' }}:** @if ($picked->isNotEmpty()){{ $picked->map->label()->implode(', ') }}@else waiting for you on your player page @endif. Each zone can only be held by one player, and every zone is final.
2. **The game:** when the official Moon Base location is designated, the player whose zone is closest wins the Grand Prize. See the [official rules]({{ route('moonbase.rules') }}).
3. **Your player page:** use the button below any time to see your zones and get more.

@if ($picked->isEmpty() && $order->contest_selections)
No zone is assigned to this entry yet. Your selections are waiting for you to pick on your player page.
@endif

@if ($player->credits() > 0)
Pick your remaining zones any time from your private player page. Each pick is final, and every zone can only be held by one player, so the good spots go fast.
@elseif ((int) $order->contest_choice_cents === 0)
Your zones were drawn at random from the available zones by our electronic draw, and they are final. Every zone can only be held by one player. You can see them any time on your private player page.
@endif

<x-mail::button :url="$player->dashboardUrl()" color="primary">
Go to my player page
</x-mail::button>

## Bring your friends

For every {{ config('contest.referral_threshold') }} new paying players who join with your personal link, you earn a free selection:

{{ $player->referralUrl() }}

${{ number_format(config('contest.fund_per_selection_cents') / 100) }} of every selection goes to our [Fallen Astronauts Educational Fund]({{ route('fund') }}), helping children who lost a loved one.

Please read the [official rules]({{ route('moonbase.rules') }}). Your player page link works for 30 days; you can always get a new one on the [contest page]({{ route('moonbase') }}).

To the Moon and beyond,<br>
The Lunar Society Network team, {{ config('lunar.podcast') }}

<x-mail::subcopy>
The Lunar Society is the sole sponsor of this contest. It is not affiliated with, sponsored or endorsed by NASA or any government agency. {{ config('lunar.disclaimer') }}
</x-mail::subcopy>
</x-mail::message>
