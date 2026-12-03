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
                'name' => 'Supporter',
                'tagline' => 'Your name on our Supporters list, with a gold e-certificate',
                'description' => 'Support the Lunar Society Network and get your name on our Supporters list with a personalized gold e-certificate. Nothing is shipped, and it does not include a Founder slot.',
                'highlights' => ['Your name on our Supporters list', 'A personalized gold Founding Supporter e-certificate by email'],
                'price' => $prices['supporter'],
                'ships' => false,
                'listing' => 'supporters',
                'sort' => 2,
            ],
            'member' => [
                'name' => 'New Member',
                'tagline' => 'Welcome to the Society',
                'description' => "Become a member of the Lunar Society Network! You'll receive a membership certificate, a welcome message, and updates about our Space Jewelry Collection. Nothing is shipped, and it does not include a Founder slot.",
                'highlights' => ['A personalized Lunar Society Network Members certificate', 'A welcome message by email', 'Updates about our Space Jewelry Collection', 'Your name on our New Members list'],
                'price' => $prices['member'],
                'ships' => false,
                'listing' => 'members',
                'sort' => 3,
            ],
            'moon-dust-sample' => [
                'name' => 'Moon Dust Specimen',
                'tagline' => 'The Founder specimen, without a name on the plaque',
                'description' => 'Receive the same vial of lunar meteorite dust and certificate of authenticity that comes in the Founder gift package, shipped to you. Your name is not on the Founders Plaque.',
                'highlights' => ['A vial of lunar meteorite dust', 'Its certificate of authenticity', 'Shipped to you or as a gift'],
                'price' => $prices['moon-dust-sample'],
                'ships' => true,
                'sort' => 4,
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
