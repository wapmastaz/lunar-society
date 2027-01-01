<?php

/*
|--------------------------------------------------------------------------
| Virtual Moon Base Contest
|--------------------------------------------------------------------------
|
| Members pick numbered zones inside our South Pole perimeter. The
| zone closest to the officially designated Moon Base site wins.
| Registration and payment stay off (CONTEST_OPEN=false) until the
| structure and the official rules are approved.
|
*/

return [
    'open' => (bool) env('CONTEST_OPEN', false),

    'closes_at' => '2028-12-31 23:59:59', // America/New_York

    'rules_version' => 'draft-2026-12',

    // 100 x 100 zones, numbered row by row from the top left: Z-00001 to Z-10000.
    'grid' => ['columns' => 100, 'rows' => 100],
    'sections' => 10, // bands of 10 rows (1,000 zones each)
    'open_sections' => (int) env('CONTEST_OPEN_SECTIONS', 10),
    'acres' => 128000, // the whole perimeter: NASA describes "hundreds of square miles" (128,000+ acres)

    // Prepaid packages: selections => price in cents.
    'packages' => [
        1 => 2500,
        5 => 11000,
        10 => 20000,
        25 => 45000,
        50 => 85000,
        100 => 150000,
    ],

    // Default entry: we assign your zones at random. Pay this once per order to pick them yourself.
    'choice_fee_cents' => 1000,

    'fund_per_selection_cents' => 500,
    'referral_threshold' => 5, // new paying players referred per free selection

    // Fewer paying players than this by the date and every contest entry is refunded in full.
    // A membership bought together with an entry stays with the member.
    'minimum' => ['players' => 100, 'by' => '2028-12-31'],

    // Cash prize by registered paying players: the highest step reached applies, and the
    // last step is the cap. Amounts in cents.
    'prize_steps' => [
        100 => 500000,
        200 => 1000000,
        300 => 1500000,
        400 => 2000000,
        500 => 2500000,
    ],

    // Surrender value of one Luna Buck, in cents.
    'luna_buck_cents' => 25,

    // Placeholder wording until MJ approves the prizes and the official rules.
    'prizes' => [
        ['title' => 'Grand Prize: The Moon Base Experience', 'text' => 'Our goal: a private tour of the Moon Base with lunch, attending the Lunar Society Plaque ceremony, with your name placed large at the top center of our Founders Plaque. The Lunar Society will make every effort to arrange it if it can be done.'],
        ['title' => 'Or choose Luna Bucks', 'text' => 'The winner may choose Luna Bucks instead, equal in value to the cash prize at $0.25 each, up to 100,000 Luna Bucks. They are redeemable within our Space Jewelry Collection.'],
        ['title' => 'Or choose a cash prize', 'text' => 'The cash prize grows with the number of registered players: $5,000 at 100 players, $10,000 at 200, $15,000 at 300, $20,000 at 400, and a maximum of $25,000 at 500 or more. Second and third place awards will be announced.'],
    ],

    'faq' => [
        ['q' => 'Who can play?', 'a' => 'Members of The Lunar Society in good standing. Not a member yet? You can join and enter in one step.'],
        ['q' => 'How do I win?', 'a' => 'Pick the zones you think are closest to where the official Moon Base will be built. When the site is officially designated, the player whose zone is closest wins, as declared by the Executive Committee and Board of The Lunar Society.'],
        ['q' => 'Do I choose my zone?', 'a' => 'By default an electronic draw assigns your zones at random from the available numbers, at no extra cost. After you pay, you watch the numbers run and stop on your zones. If you would rather pick your own, add $10 to your order (one fee, however many zones you buy) and choose them on the map. Staff never choose zones for anyone.'],
        ['q' => 'What do I receive after I register?', 'a' => 'Once your payment is confirmed, you receive an acknowledgement of your player status, a confirmation number and further instructions, including your zones and a link to your private player page. You see it on screen and get a copy by email.'],
        ['q' => 'Can I change a zone after I get it?', 'a' => 'No. Every zone is final. Every zone can only be held by one player, but one player can hold many zones.'],
        ['q' => 'How many zones can I hold?', 'a' => 'As many as you buy. Packages run from 1 selection for $25 up to 100 selections for $1,500, a saving of $1,000. If you choose your own, you can pick them all at once or over time from your player page.'],
        ['q' => 'What is the prize?', 'a' => 'A cash prize that grows with the number of players: $5,000 at 100 players up to a maximum of $25,000 at 500 players. The winner can instead choose Luna Bucks of equal value at $0.25 each (up to 100,000 Luna Bucks), or the Moon Base Experience if it can be arranged.'],
        ['q' => 'What if two players are equally close?', 'a' => 'They share the prize equally. Both are invited on the Moon Base Experience if it is arranged, and a cash or Luna Bucks prize is split between them.'],
        ['q' => 'What happens if the contest does not reach its minimum?', 'a' => 'If fewer than 100 players have registered by December 31, 2028, every contest entry is refunded in full. A membership you bought with your entry stays yours.'],
        ['q' => 'Where does the money go?', 'a' => '$5 of every selection goes to our Fallen Astronauts Educational Fund, helping children who lost a loved one. The rest supports The Lunar Society and the prizes.'],
        ['q' => 'How do referrals work?', 'a' => 'Every player gets a personal referral link. For every 5 new paying players who join with your link, you earn a free selection.'],
        ['q' => 'When does the contest close?', 'a' => 'Entries close on December 31, 2028. The winner is determined once the official Moon Base location is designated.'],
        ['q' => 'Are prizes taxable?', 'a' => 'Yes. Prize winners are responsible for taxes, and we will issue a Form 1099 where the law requires it.'],
    ],
];
