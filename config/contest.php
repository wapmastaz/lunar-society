<?php

/*
|--------------------------------------------------------------------------
| Virtual Moon Base Contest
|--------------------------------------------------------------------------
|
| Members pick numbered quadrants inside our South Pole perimeter. The
| quadrant closest to the officially designated Moon Base site wins.
| Registration and payment stay off (CONTEST_OPEN=false) until the
| structure and the official rules are approved.
|
*/

return [
    'open' => (bool) env('CONTEST_OPEN', false),

    'closes_at' => '2028-12-31 23:59:59', // America/New_York

    'rules_version' => 'draft-2026-12',

    // 100 x 100 quadrants, numbered row by row from the top left: Q-00001 to Q-10000.
    'grid' => ['columns' => 100, 'rows' => 100],
    'sections' => 10, // bands of 10 rows (1,000 quadrants each)
    'open_sections' => (int) env('CONTEST_OPEN_SECTIONS', 10),
    'acres' => 500000, // the whole perimeter

    // Prepaid packages: selections => price in cents.
    'packages' => [
        1 => 2500,
        5 => 11000,
        10 => 20000,
        25 => 45000,
        50 => 85000,
        100 => 150000,
    ],

    'fund_per_selection_cents' => 500,
    'referral_threshold' => 5, // new paying players referred per free selection

    // If the contest misses this by the date, every entry is refunded in full.
    'minimum' => ['players' => 200, 'cents' => 1000000, 'by' => '2027-01-31'],

    // Placeholder wording until MJ approves the prizes and the official rules.
    'prizes' => [
        ['title' => 'Grand Prize: The Moon Base Experience', 'text' => 'Our goal: a private tour of the Moon Base with lunch, attending the Lunar Society Plaque ceremony, with your name placed large at the top center of our Founders Plaque. The Lunar Society will make every effort to arrange it if it can be done.'],
        ['title' => 'Or choose Luna Bucks', 'text' => 'The winner may choose Luna Bucks instead, redeemable within our Space Jewelry Collection.'],
        ['title' => 'Or choose a cash prize', 'text' => 'The cash amount depends on the number of registered players and will be set out in the official rules.'],
    ],

    'faq' => [
        ['q' => 'Who can play?', 'a' => 'Members of The Lunar Society in good standing. Not a member yet? You can join and enter in one step.'],
        ['q' => 'How do I win?', 'a' => 'Pick the quadrants you think are closest to where the official Moon Base will be built. When the site is officially designated, the player whose quadrant is closest wins, as declared by the Executive Committee and Board of The Lunar Society.'],
        ['q' => 'Can I change a quadrant after I pick it?', 'a' => 'No. Each pick is final, so choose carefully. Every quadrant can only be held by one player.'],
        ['q' => 'How many quadrants can I pick?', 'a' => 'As many as you buy. Packages run from 1 selection for $25 up to 100 selections for $1,500, a saving of $1,000. You can pick them all at once or over time from your player page.'],
        ['q' => 'What happens if the contest does not reach its minimum?', 'a' => 'If we do not reach our minimum number of players by the date in the official rules, every contest entry is refunded in full.'],
        ['q' => 'Where does the money go?', 'a' => '$5 of every selection goes to our Fallen Astronauts Educational Fund, helping children who lost a loved one. The rest supports The Lunar Society and the prizes.'],
        ['q' => 'How do referrals work?', 'a' => 'Every player gets a personal referral link. For every 5 new paying players who join with your link, you earn a free selection.'],
        ['q' => 'When does the contest close?', 'a' => 'Entries close on December 31, 2028. The winner is determined once the official Moon Base location is designated.'],
        ['q' => 'Are prizes taxable?', 'a' => 'Yes. Prize winners are responsible for taxes, and we will issue a Form 1099 where the law requires it.'],
    ],
];
