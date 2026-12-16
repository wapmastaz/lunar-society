<x-mail::message>
# You earned {{ $count === 1 ? 'a free selection' : $count.' free selections' }}!

Dear {{ \Illuminate\Support\Str::before($player->full_name, ' ') ?: 'player' }},

Thank you for spreading the word. {{ config('contest.referral_threshold') }} new players joined the Moon Base Contest with your link, so you have {{ $count === 1 ? 'a free selection' : $count.' free selections' }} to pick.

<x-mail::button :url="$player->dashboardUrl()" color="primary">
Pick my free quadrant
</x-mail::button>

Keep sharing your link: {{ $player->referralUrl() }}

To the Moon and beyond,<br>
The Lunar Society Network team
</x-mail::message>
