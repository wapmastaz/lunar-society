<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Ways to support besides a Founder slot. A product with a price of 0 stays hidden.
     */
    public function run(): void
    {
        $prices = config('lunar.offerings');
        $listedAfter = Product::donorListDates()['after'];

        // Earlier line-ups, retired. Kept (inactive) so past orders still show what was bought.
        Product::whereIn('slug', ['space-pebble', 'generous-supporter', 'affiliate-membership', 'follower', 'moon-dust-supporter', 'trade-associate', 'booster'])->update(['active' => false]);

        $products = [
            'founding-donor' => [
                'name' => 'Founding Donor',
                'tagline' => 'Your name on our Founding Donor list',
                'description' => "Get your name on our Founding Donor list here on the site, published after {$listedAfter}. Nothing is shipped, and it does not include a Founder slot.",
                'highlights' => ["Your name on the Founding Donor list on our site, published after {$listedAfter}", 'Our heartfelt thanks'],
                'price' => $prices['founding-donor'],
                'ships' => false,
                'listing' => 'boosters',
                'sort' => 1,
            ],
            'supporter' => [
                'name' => 'Contributor',
                'tagline' => 'Your name on our Contributors list, with a gold e-certificate',
                'description' => 'For people who want to contribute to the foundation efforts. Your name goes on our Contributors list and you receive a personalized gold Founding Contributor e-certificate. Nothing is shipped, and it does not include a Founder slot.',
                'highlights' => ['Your name on our Contributors list', 'A personalized gold Founding Contributor e-certificate by email'],
                'price' => $prices['supporter'],
                'ships' => false,
                'listing' => 'supporters',
                'sort' => 2,
            ],
            'member' => [
                'name' => 'Membership',
                'tagline' => 'One-year membership for the 2027 calendar year',
                'description' => 'Includes one-year membership for the 2027 calendar year, with a personalized Members certificate and a welcome message. Nothing is shipped, and it does not include a Founder slot.',
                'highlights' => ['One-year membership for the 2027 calendar year', 'A personalized Lunar Society Network Members certificate', 'A welcome message by email', 'Your name on our New Members list'],
                'price' => $prices['member'],
                'ships' => false,
                'listing' => 'members',
                'sort' => 3,
            ],
            'holiday-member' => [
                'name' => 'December Holiday Membership',
                'tagline' => 'Special holiday offer, December 2026 only',
                'description' => 'Join The Lunar Society for only $19 during December 2026 and enjoy all member benefits through December 31, 2026. Renew in January 2027 for only $'.config('lunar.holiday_offer.renewal_price').'. Nothing is shipped, and it does not include a Founder slot.',
                'highlights' => ['All member benefits through December 31, 2026', 'A personalized Lunar Society Network Members certificate', 'Renew in January 2027 for only $'.config('lunar.holiday_offer.renewal_price').' instead of $79', 'Your name on our New Members list'],
                'price' => $prices['holiday-member'],
                'ships' => false,
                'listing' => 'members',
                'sort' => 0,
            ],
            'holiday-renewal' => [
                'name' => '2027 Membership Renewal',
                'tagline' => 'Special January renewal for December members',
                'description' => 'Renew your December Holiday Membership for the 2027 calendar year for only $'.config('lunar.holiday_offer.renewal_price').' instead of $79. Nothing is shipped, and it does not include a Founder slot.',
                'highlights' => ['One-year membership for the 2027 calendar year', 'A personalized Lunar Society Network Members certificate', 'Your name stays on our New Members list'],
                'price' => config('lunar.holiday_offer.renewal_price'),
                'ships' => false,
                'listing' => 'members',
                'sort' => 8,
            ],
            'special-lunar-package' => [
                'name' => 'Special Lunar Package',
                'tagline' => 'Moon dust specimen and one-year membership',
                'description' => 'Includes one-year membership, plus a vial of lunar meteorite dust with its certificate of authenticity, shipped to you. Your name is not on the Founders Plaque.',
                'highlights' => ['One-year membership for the 2027 calendar year', 'A vial of lunar meteorite dust', 'Its certificate of authenticity', 'A personalized Lunar Society Network Members certificate', 'Shipped to you or as a gift'],
                'price' => $prices['special-lunar-package'],
                'ships' => true,
                'listing' => 'members',
                'sort' => 4,
            ],
            'moon-dust-sample' => [
                'name' => 'Moon Dust Specimen',
                'tagline' => 'The Founder specimen, without a name on the plaque',
                'description' => 'Receive the same vial of lunar meteorite dust and certificate of authenticity that comes in the Founder gift package, shipped to you. Your name is not on the Founders Plaque.',
                'highlights' => ['A vial of lunar meteorite dust', 'Its certificate of authenticity', 'Shipped to you or as a gift'],
                'price' => $prices['moon-dust-sample'],
                'ships' => true,
                'sort' => 5,
            ],
            'misc' => [
                'name' => 'Miscellaneous Purchase',
                'tagline' => 'Moon lots, jewelry, space specimens and other products',
                'description' => 'Pay for a moon lot or property, Space Jewelry, a space specimen or another Lunar Society product at the price you were quoted. Tell us what it is for and we will be in touch.',
                'highlights' => null,
                'price' => $prices['misc'],
                'ships' => true,
                'sort' => 9,
            ],
        ];

        foreach ($products as $slug => $p) {
            $price = (float) $p['price'];

            Product::updateOrCreate(['slug' => $slug], [
                'name' => $p['name'],
                'tagline' => $p['tagline'],
                'description' => $p['description'],
                'highlights' => $p['highlights'],
                'price_cents' => (int) round($price * 100),
                'image_path' => $p['image_path'] ?? null,
                'ships' => $p['ships'],
                'listing' => $p['listing'] ?? null,
                'barter' => $p['barter'] ?? false,
                'sort' => $p['sort'],
                'active' => $price > 0,
            ]);
        }
    }
}
