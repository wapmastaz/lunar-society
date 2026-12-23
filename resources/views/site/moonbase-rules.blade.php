@php
    $packages = \App\Services\Contest::packages();
    $minimum = config('contest.minimum');
    $by = \Illuminate\Support\Carbon::parse($minimum['by'])->format('F j, Y');
@endphp
<x-site-page title="Moon Base Contest: Official Rules" eyebrow="Virtual Moon Base Contest" intro="Draft. The complete official rules are being finalized and will be published here before registration opens. Version {{ config('contest.rules_version') }}.">
    <h2>1. Sponsor</h2>
    <p>The Virtual Moon Base Contest is sponsored solely by The Lunar Society ({{ config('lunar.brand') }}). It is not affiliated with, sponsored, administered or endorsed by NASA or any other government agency, and no endorsement is implied. References to official lunar plans are factual only.</p>

    <h2>2. Who can play</h2>
    <p>The contest is open to members of The Lunar Society in good standing who give a valid membership number. Eligibility requirements, including age and location, will be set out in the final rules. Void where prohibited.</p>

    <h2>3. How to enter</h2>
    <ul>
        <li>Register with your full name, membership number and email address, and accept these rules.</li>
        <li>A standard entry is ${{ number_format(($packages[1] ?? 2500) / 100) }} for one zone selection. Prepaid packages: @foreach ($packages as $n => $cents){{ $n }} for ${{ number_format($cents / 100) }}{{ $loop->last ? '.' : ', ' }}@endforeach</li>
        <li>${{ number_format(config('contest.fund_per_selection_cents') / 100) }} of every selection goes to our Fallen Astronauts Educational Fund.</li>
        <li>Each of the {{ number_format(\App\Services\Contest::totalQuadrants()) }} zones can be held by only one player. A zone is reserved once payment is confirmed. Selections cannot be changed after they are submitted.</li>
        <li>Zones are assigned to the player at random by an automated draw when payment is confirmed. A player may instead pay a one-time ${{ number_format(\App\Services\Contest::choiceFeeCents() / 100) }} fee per order to choose the zones themselves. The Lunar Society does not choose or change any player's zones. The choice fee is not part of the donation to the Fund and does not improve any player's chances beyond the zone chosen.</li>
    </ul>

    <h2>4. Free entry</h2>
    <p>[To be completed: an alternative method of free entry, if required.]</p>

    <h2>5. Referrals</h2>
    <p>Every player receives a personal referral link. For every {{ config('contest.referral_threshold') }} new players who register with that link and pay for an entry, the referring player earns one free selection. Referrals are recorded automatically when a new player registers through the link.</p>

    <h2>6. Minimum participation</h2>
    <p>If fewer than {{ number_format($minimum['players']) }} players have registered by {{ $by }}, every contest entry is refunded in full. A membership bought together with an entry stays with the member.</p>

    <h2>7. Closing date and winner</h2>
    <p>Entries close on {{ \App\Services\Contest::closesAt()->format('F j, Y') }}. The winner is the player whose zone is closest to the officially designated Moon Base location, as determined and declared by the Executive Committee and Board of The Lunar Society once that location is established. If two or more players are equally close, they share the prize equally. [To be completed: how distance is measured, and what happens if the location is outside the contest area or not designated by a stated date.]</p>

    <h2>8. Prizes</h2>
    <ul>
        @foreach (config('contest.prizes') as $prize)
            <li><strong>{{ $prize['title'] }}:</strong> {{ $prize['text'] }}</li>
        @endforeach
    </ul>
    <p>[To be completed: final prize options, their approximate retail values, and conditions.] Prize winners are responsible for all taxes. The Lunar Society will issue a Form 1099 where required by law.</p>

    <h2>9. Privacy</h2>
    <p>We use your details to run the contest and contact you about it. Optional details help us understand our players. We never see or store card details. Newsletter emails are only sent if you opt in. See our <a href="{{ route('privacy') }}">Privacy Policy</a>.</p>

    <h2>10. Questions</h2>
    <p>Email us at {{ config('lunar.email') }}. See also the <a href="{{ route('moonbase') }}">contest page</a> and our <a href="{{ route('disclaimer') }}">Disclaimer</a>.</p>
</x-site-page>
