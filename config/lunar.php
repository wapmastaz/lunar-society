<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Business details
    |--------------------------------------------------------------------------
    |
    | Values marked CONFIRM are still waiting on the client.
    |
    */

    'brand' => 'The Lunar Society Network',
    'podcast' => 'Adventures With Mr SuperTrump',
    'entity' => env('LUNAR_ENTITY', 'Mr SuperTrump'), // CONFIRM exact legal name (Stripe: Adventures With Mr SuperTrump LLC)
    'domain' => env('LUNAR_DOMAIN', 'MrSuperTrump.com'), // CONFIRM
    'city' => env('LUNAR_CITY', 'Boca Raton, FL 33445'), // CONFIRM (welcome email said Delray Beach)
    'email' => env('LUNAR_EMAIL', 'MrSuperTrump77@gmail.com'),

    // Blind copy of every order confirmation, comma separated. Empty means no copy.
    'confirmation_bcc' => env('LUNAR_CONFIRMATION_BCC', ''),
    // Gets a "New payment" email, with the class, for every completed payment.
    'notify_email' => env('LUNAR_NOTIFY_EMAIL', env('LUNAR_EMAIL', 'MrSuperTrump77@gmail.com')),
    'phone' => env('LUNAR_PHONE'),
    'host_portrait' => env('LUNAR_HOST_PORTRAIT') ?: 'images/mj-schultz.webp', // path under public/
    'set_aside_recipient' => env('LUNAR_SET_ASIDE_RECIPIENT'), // CONFIRM; FAQ entry hidden until set

    /*
    |--------------------------------------------------------------------------
    | Registry rules
    |--------------------------------------------------------------------------
    */

    'capacity' => 1000,
    'plaque_size' => '12" x 18"',
    'plaque_material' => 'aerospace-grade 6061-T6 aluminum',
    'target_date' => 'January 18, 2029', // MJ Schultz's stated goal, always shown as a target
    'target_date_short' => '2029',
    'queue_via_scheduler' => (bool) env('QUEUE_VIA_SCHEDULER', false),
    'hold_minutes' => 35, // outlives the 31-minute Stripe Checkout session
    'name_lock_hours' => 48,
    'name_max_length' => 30,
    'couple_addon_cents' => 3000,
    'processing_fee_cents' => (int) env('LUNAR_PROCESSING_FEE_CENTS', 1500), // flat: $5 Fallen Astronauts Education Fund + $10 S&H

    /*
    |--------------------------------------------------------------------------
    | Physical gift
    |--------------------------------------------------------------------------
    |
    | When the pebble gift box is included, Stripe collects a shipping address
    | and the shipping cutoffs are shown. CONFIRM with the client.
    |
    */

    'pebble_included' => (bool) env('LUNAR_PEBBLE_INCLUDED', false),

    // The physical Founder gift package, mailed to the address on the registration form.
    'founder_package' => [
        'A personalized Lunar Society Network certificate',
        'A Lunar Society Network presentation folder',
        'A vial of lunar meteorite dust with its certificate of authenticity',
        'Confirmation of your name\'s inclusion on the Founders Plaque',
        'Other special Lunar Society Network collectibles',
    ],

    // The gift package ships in a 12" x 14" mailing box.
    'package_box_size' => '12" x 14"',

    'delivery_by' => 'January 31, 2027',

    'delivery_notice' => 'Physical gift packages are expected to be delivered by January 31, 2027. Please consider this delivery timeframe when purchasing a membership as a Christmas gift.',

    // Ways to support besides a Founder slot (dollars; 0 hides one). Run
    // `php artisan db:seed --class=ProductSeeder --force` after changing these.
    // Only items that ship carry the $15 fee.
    'offerings' => [
        'luna-bucks' => env('LUNAR_LUNA_BUCKS_PRICE', 400), // 1000 Luna Bucks ($500) + free membership ($79)
        'moon-acreage' => env('LUNAR_MOON_ACREAGE_PRICE', 99), // four lunar lots + membership; Dan sends the papers
        'open-contribution' => 10, // any amount from misc_min_open; lifetime from lifetime_from_cents
        'founding-donor' => env('LUNAR_FOUNDING_DONOR_PRICE', 20), // name on the Founding Donor list
        'supporter' => env('LUNAR_SUPPORTER_PRICE', 49), // Contributor: Contributors list + gold e-certificate
        'member' => env('LUNAR_MEMBER_PRICE', 79), // 2027 Membership; follows member_price_schedule from 2027
        'holiday-member' => env('LUNAR_HOLIDAY_MEMBER_PRICE', 19), // December 2026 only, see holiday_offer
        'new-year-combo' => env('LUNAR_NEW_YEAR_COMBO_PRICE', 58), // membership through June 30, 2027, sold with a game entry ($58 + $25 = $83)
        'special-lunar-package' => env('LUNAR_SPECIAL_PACKAGE_PRICE', 99), // moon dust vial + membership, ships (+ fee)
        'moon-dust-sample' => env('LUNAR_MOON_DUST_PRICE', 0), // replaced by the Special Lunar Package
        'misc' => 1, // pay-any-amount form; the buyer enters the price Dan quoted
    ],

    // 2027 Membership fee by the quarter you join in (dollars, Eastern time).
    // Before the first date the Membership offering price above applies.
    'member_price_schedule' => [
        '2027-01-01' => 79,
        '2027-04-01' => 59,
        '2027-07-01' => 39,
        '2027-10-01' => 19,
    ],

    // December holiday membership: on sale through this date (Eastern), renewable in January for less.
    'holiday_offer' => [
        'until' => '2026-12-31',
        'renewal_price' => 49,
        // December members renew for the renewal price through a personal link, in this window.
        'renew_from' => '2027-01-01',
        'renew_until' => '2027-01-31',
        // Shown as the Q4 card of the fee table.
        'q4_from' => '2026-10-01',
    ],

    // New Year Combo: a membership through June 30, 2027 sold with one game entry, from the day after the December offer.
    'new_year_combo' => [
        'until' => '2027-06-30',
        'expires' => 'June 30, 2027',
    ],

    'member_benefits' => [
        'Receive periodic newsletters and updates.',
        'Enjoy savings on the upcoming Out of This World Designer Space Jewelry Collection.',
        'Access free games for current members.',
        'Get opportunities to win exciting prizes.',
        'Become part of The Lunar Society community.',
    ],

    'luna_bucks' => 'Luna Bucks can be used throughout The Lunar Society for special events and other member benefits. Full details will be provided to all members and emailed in early 2027.',

    // Miscellaneous purchases: the buyer picks a category, says what it is for and pays the quoted amount.
    'misc_categories' => [
        'jewelry' => 'Out of This World Designer Space Jewelry',
        'specimen' => 'Space specimen',
        'moon-lot' => 'Moon lot / property',
        'other' => 'Other Lunar Society product',
    ],
    'misc_min' => 1,
    'misc_max' => 10000,

    // Open contributions: any amount from this many dollars. At or above lifetime_from_cents
    // the giver becomes an Honorary Lifetime Member and is mailed a Luna Dust package.
    'open_min' => 10,
    'lifetime_from_cents' => 21500,

    // Luna Bucks Holiday Special, shown on the page and in the email.
    'luna_bucks_offer' => [
        'bucks' => 1000,
        'value' => 500,
        'membership_value' => 79,
        'fund_share' => 20,
    ],

    // Fallen Astronauts Educational Fund: share of net income set aside, and its milestones.
    'fund' => [
        'share_percent' => 5,
        'account_threshold' => 500,
        'plateau' => 20000,
        'donate_url' => env('LUNAR_FUND_DONATE_URL', 'https://gofund.me/724b2a8b7'),
    ],

    // TikTok Pixel for the public site. Only loads in production. Empty turns it off.
    'tiktok_pixel_id' => env('TIKTOK_PIXEL_ID', 'DCKPB43C77U4T9CAVBN0'),

    // The Space Jewelry Collection. Empty: emails say it is coming soon.
    'jewelry_url' => env('LUNAR_JEWELRY_URL'),

    // Signs the Founding Contributor and New Member e-certificates.
    'certificate_signatory' => ['name' => 'Mitchell J Schultz', 'title' => 'Executive Director'],

    // Image for an offering page without its own photo. Path under public/.
    'souvenir_image' => env('LUNAR_PEBBLE_IMAGE'),

    // The Founding Donor list goes up on the site from this date ("published after December 31st").
    'donor_list_from' => '2027-01-01',

    // What the flat $15 fee pays for.
    'fee_note' => '$5 for the Fallen Astronauts Education Fund and $10 for shipping and handling',

    'shipping_cutoffs' => [
        'standard' => 'December 12',
        'expedited' => 'December 18',
    ],

    /*
    |--------------------------------------------------------------------------
    | Charter (shared by the homepage opening and the /charter page)
    |--------------------------------------------------------------------------
    */

    'charter' => [
        'adopted' => 'Adopted on this 13th day of November 2026, under the light of the full moon.',
        'place' => 'Delray Beach, Florida',
        'signatory' => 'Mitchell J. Schultz',
        'preamble' => 'We, the founding members of The Lunar Society Network, unite in the spirit of free inquiry, mutual curiosity, and cosmic stewardship. Inspired by the fellowship of philosophers, makers, and thinkers who once gathered under the light of the full moon, we establish this Society to bridge the gap between theoretical knowledge and real-world application, extending our vigilance from the Earth beneath our feet to the stars above our heads.',
        'mission' => 'The purpose of the Society is to foster interdisciplinary dialogue, collaborative experimentation, and the advancement of science, technology, commerce, and the humanities for the betterment of humankind and the cosmos.',
        'peace' => 'The Society is dedicated to the active fostering of Intergalactic Peace in Space. We stand firmly for the prevention and avoidance of space wars.',
    ],

    /*
    |--------------------------------------------------------------------------
    | Required legal text (verbatim from the client)
    |--------------------------------------------------------------------------
    */

    'disclaimer' => 'The Lunar Society Network is an independent listener engagement project produced by the Adventures With Mr SuperTrump podcast and is not affiliated with, sponsored by, or endorsed by Donald J. Trump, the Trump Organization, NASA, or any government agency.',

    'satire_notice' => "The Lunar Society Network is a creative extension of an independent comedy broadcast. Our goal is to send the Founders Plaque to the Moon on a commercial payload. If that can't happen, it will be permanently displayed in the podcast studio.",

    'citizenship' => 'I certify that I am a United States citizen.',

    'acknowledgement' => 'The above applicant hereby applies to be a founding member of The Lunar Society Network and, by doing so, acknowledges having read the Society\'s Charter. Further, the applicant agrees to abide by these terms and conditions and now wishes to become a founding member of The Lunar Society Network.',

    'marketing_consent' => 'I give permission to receive additional emails and communications from The Lunar Society Network.',

    'consent_spelling' => 'I certify that the spelling of the name is correct. I understand the name locks 48 hours after my confirmation email and cannot be changed after that, because the plaque is laser engraved.',

    'consent_terms' => 'I have read and agree to the Terms of Service. I understand and agree that this is an independent project unaffiliated with Donald J. Trump or any government agency, as detailed in the Disclaimer.',

];
