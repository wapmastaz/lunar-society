<x-mail::message>
# Your Moon Base Contest player page

You asked for a link to your player page. Here you can see your quadrants, pick the selections you have left and share your referral link.

@foreach ($players as $player)
<x-mail::button :url="$player->dashboardUrl()" color="primary">
Open my player page{{ $players->count() > 1 ? ' ('.($player->memberNumberLabel() ?? $player->full_name).')' : '' }}
</x-mail::button>
@endforeach

The link works for 30 days. Didn't ask for it? You can ignore this email.

To the Moon and beyond,<br>
The Lunar Society Network team
</x-mail::message>
