<?php

namespace Tests\Feature\Lunar;

use App\Actions\CompleteOrder;
use App\Enums\OrderStatus;
use App\Http\Controllers\CheckoutController;
use App\Mail\OrderConfirmation;
use App\Mail\RenewalOffer;
use App\Mail\SaleNotification;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\Registry;
use Barryvdh\DomPDF\Facade\Pdf;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;
use Tests\Concerns\InteractsWithRegistry;
use Tests\TestCase;

class PebbleTest extends TestCase
{
    use InteractsWithRegistry, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpRegistry();
    }

    public function test_offerings_are_listed_apart_from_founders_and_hide_at_zero(): void
    {
        Product::create(['slug' => 'follower', 'name' => 'Follower', 'price_cents' => 4900, 'active' => true]);
        Product::create(['slug' => 'booster', 'name' => 'Booster', 'price_cents' => 2500, 'active' => true]);
        $this->seed(ProductSeeder::class);

        $this->assertFalse(Product::firstWhere('slug', 'follower')->active);
        $this->assertFalse(Product::firstWhere('slug', 'booster')->active);
        $this->assertFalse(Product::firstWhere('slug', 'moon-dust-sample')->active, 'Moon Dust is hidden by default');
        $this->get('/membership/moon-dust-sample')->assertNotFound();

        $this->get('/')
            ->assertSee('Something Bigger')
            ->assertSee('separate from Registered Founder memberships')
            ->assertSee('Become a Founding Donor')
            ->assertSee('$20')
            ->assertSee('Become a Contributor')
            ->assertSee('$49')
            ->assertSee('Join Now')
            ->assertSee('$79')
            ->assertDontSee('Booster')
            ->assertDontSee('Moon Dust Specimen')
            ->assertDontSee('Follower')
            ->assertSee('Alpha Founder')
            ->assertSee('MJ Schultz, aka Mr SuperTrump, occupies positions #001 to #005')
            ->assertSee('Holiday Gift Delivery Notice');
    }

    public function test_membership_page_shows_the_three_options_and_old_urls_redirect(): void
    {
        $this->seed(ProductSeeder::class);

        $this->get('/membership')
            ->assertOk()
            ->assertSee('The Lunar Society Contribution Page')
            ->assertSee('Be Part of Something Bigger.')
            ->assertSee('Support our mission for Galactic Peace and No Wars in Space')
            ->assertSeeInOrder([
                'Come Get Your Luna Bucks', 'Purchase 1,000 Luna Bucks', '$500', 'Save 20%', '-$100', 'FREE ($79)', 'Your cost', '$400', 'you save $179', 'Get Your Luna Bucks – $400',
                'Alpha Founding Membership (Tier I)', '$214', '($199 + $15)', 'Become a Founder',
                'Beta Founding Membership (Tier II)', '$164', '($149 + $15)', 'Become a Founder',
                'Moon Acreage Package', '$99', 'Four lots of lunar acreage, verified information and membership', 'Get Your Moon Lots',
                'Space Specimen Package', '$114', '($99 + $15)',
                'Annual Membership', '$79', 'one-year membership for the 2027 calendar year', 'Join Now',
                'Contributor', '$49', 'contribute to the foundation efforts', 'Become a Contributor',
                'Founding Donor', '$20', 'published after December 31st', 'Become a Founding Donor',
                'Special Holiday Offer: December Holiday Membership', '$19',
                'Open Contribution', 'From $10', '$215 or more:', 'Honorary Lifetime Membership',
                'Miscellaneous Purchases',
            ])
            ->assertSee('Founding Contributor')
            ->assertSee(route('claim', 'standard'), false)
            ->assertSee(route('claim', 'alpha'), false)
            ->assertSeeInOrder(['Membership Fees', 'Q4 2026', '$19', 'October 1 to December 31, 2026', 'Q1 2027', '$79', 'Q2 2027', '$59', 'Q3 2027', '$39', 'Membership fees are based on the quarter'])
            ->assertDontSee('Q4 2027')
            ->assertSee('Membership Benefits')
            ->assertSee('Access free games for current members.')
            ->assertSee('Luna Bucks can be used throughout The Lunar Society')
            ->assertSee('Jewelry and Other Products')
            ->assertSee(route('souvenirs.show', 'misc').'?category=moon-lot', false);

        $this->get('/souvenirs')->assertRedirect('/membership')->assertStatus(301);
        $this->get('/souvenirs/supporter')->assertRedirect('/membership/supporter')->assertStatus(301);
        $this->get('/')->assertSee('href="'.route('souvenirs').'"', false);
    }

    public function test_only_items_that_ship_carry_the_fee(): void
    {
        config(['lunar.offerings.moon-dust-sample' => 99]);
        $this->seed(ProductSeeder::class);

        // [PayPal amount, fee]
        foreach (['founding-donor' => [2000, 0], 'supporter' => [4900, 0], 'member' => [7900, 0], 'moon-dust-sample' => [11400, 1500]] as $slug => [$amount, $fee]) {
            $product = Product::firstWhere('slug', $slug);

            Livewire::test('pages::souvenir-checkout', ['product' => $product])
                ->set('email', "{$slug}@example.test")
                ->set('list_name', 'Jane Patriot')
                ->set('consent_terms', true)
                ->call('start')
                ->assertHasNoErrors();

            $order = Order::where('email', "{$slug}@example.test")->sole();
            $this->assertSame([$amount, $fee], [$order->amount_cents, $order->processing_fee_cents], $slug);
            $this->assertSame($product->listing ? 'Jane Patriot' : null, $order->list_name, $slug);
        }

        $this->get('/membership/founding-donor')->assertSee('Founding Donor list')->assertSee('December 31st')->assertDontSee('+ $15');
        $this->get('/membership/supporter')->assertSee('Contributors list')->assertSee('Founding Contributor')->assertDontSee('+ $15');
        $this->get('/membership/member')->assertSee('Members certificate')->assertSee('New Members list')->assertDontSee('+ $15');
        $this->get('/membership/moon-dust-sample')
            ->assertSee('lunar meteorite dust')
            ->assertSee('certificate of authenticity')
            ->assertSee('not on the Founders Plaque')
            ->assertSee('+ $15')
            ->assertDontSee('Name for our');
    }

    public function test_listed_offerings_need_a_name_for_the_list(): void
    {
        $this->seed(ProductSeeder::class);

        Livewire::test('pages::souvenir-checkout', ['product' => Product::firstWhere('slug', 'member')])
            ->set('email', 'fan@example.test')
            ->set('consent_terms', true)
            ->call('start')
            ->assertHasErrors(['list_name' => 'required']);
    }

    public function test_lists_show_paid_names_and_founding_donors_only_after_december_31(): void
    {
        $this->seed(ProductSeeder::class);

        foreach (['founding-donor' => 'Bob Donor', 'supporter' => 'Sam Supporter', 'member' => 'Mia Member'] as $slug => $name) {
            Order::create([
                'product_id' => Product::firstWhere('slug', $slug)->id,
                'status' => OrderStatus::Paid,
                'amount_cents' => 100,
                'email' => "{$slug}@example.test",
                'list_name' => $name,
                'paid_at' => now(),
            ]);
        }

        $this->travelTo('2026-12-31 12:00', fn () => $this->get('/supporters')
            ->assertOk()
            ->assertSee('Founding Donors')
            ->assertSee('New Members')
            ->assertSee('Mia M.')
            ->assertSee('Sam S.')
            ->assertDontSee('Bob D.')
            ->assertSee('The Founding Donor list will be published here after December 31st.'));

        $this->travelTo('2027-01-01 12:00', fn () => $this->get('/supporters')->assertSee('Bob D.'));
    }

    public function test_specimen_is_paid_by_card_and_ships(): void
    {
        Mail::fake();
        Queue::fake();
        config(['lunar.offerings.moon-dust-sample' => 99]);
        $this->seed(ProductSeeder::class);
        $this->fakeStripe(extra: ['shipping_details' => [
            'name' => 'Dusty Rhodes',
            'address' => ['line1' => '1 Main St', 'line2' => null, 'city' => 'Boca Raton', 'state' => 'FL', 'postal_code' => '33445', 'country' => 'US'],
        ]]);

        $product = Product::firstWhere('slug', 'moon-dust-sample');
        $order = app(Registry::class)->reserveSouvenir($product, ['email' => 'dust@example.test']);

        $this->post(route('checkout.start', $order))->assertRedirect('https://checkout.stripe.com/c/pay/cs_test_1');
        $this->get(route('checkout.return', $order))->assertRedirect(route('orders.show', $order));

        $order->refresh();
        $this->assertTrue($order->isPaid());
        $this->assertSame('Boca Raton', $order->shipping['address']['admin_area_2']);
        $this->assertSame('Dusty Rhodes', $order->shipping['name']['full_name']);

        Http::assertSent(fn ($request) => $request->method() === 'POST'
            && $request['line_items'][0]['price_data']['unit_amount'] == 9900
            && $request['line_items'][1]['price_data']['unit_amount'] == 1500
            && $request['shipping_address_collection']['allowed_countries'] === ['US']);

        Mail::assertQueued(OrderConfirmation::class, function ($mail) {
            $mail->assertSeeInHtml('Holiday Gift Delivery Notice');
            $mail->assertDontSeeInHtml('Barter');

            return $mail->hasTo('dust@example.test');
        });
        Mail::assertQueued(SaleNotification::class, fn ($mail) => str_starts_with($mail->envelope()->subject, 'New payment: Moon Dust Specimen, $114.00'));

        // Cancelling on Stripe returns to the product page.
        $this->assertSame(route('souvenirs.show', $product), (new \ReflectionMethod(CheckoutController::class, 'cancelUrl'))->invoke(app(CheckoutController::class), $order));
    }

    public function test_new_member_gets_the_welcome_email_and_certificate(): void
    {
        $this->seed(ProductSeeder::class);

        $order = new Order(['amount_cents' => 7900, 'payer_first_name' => 'Mia', 'list_name' => 'Mia Member']);
        $order->setRelation('product', Product::firstWhere('slug', 'member'));

        $mail = new OrderConfirmation($order);
        $this->assertSame('Welcome New Member! Your Lunar Society Network certificate', $mail->envelope()->subject);
        $mail->assertSeeInHtml('Welcome New Member!');
        $mail->assertSeeInHtml('Members certificate (attached to this email)');
        $mail->assertSeeInHtml('Space Jewelry Collection is coming soon');
        $mail->assertSeeInHtml('nothing is shipped');
        $this->assertCount(1, $mail->attachments());
        $this->assertSame('Lunar-Society-New-Member-Certificate.pdf', $mail->attachments()[0]->as);

        config(['lunar.jewelry_url' => 'https://example.test/jewelry']);
        (new OrderConfirmation($order))->assertSeeInHtml('https://example.test/jewelry')->assertDontSeeInHtml('coming soon');
    }

    public function test_supporter_gets_a_gold_certificate_and_founding_donor_a_simple_thank_you(): void
    {
        $this->seed(ProductSeeder::class);

        $supporter = new Order(['amount_cents' => 4900, 'payer_first_name' => 'Sam', 'list_name' => 'Sam Supporter']);
        $supporter->setRelation('product', Product::firstWhere('slug', 'supporter'));
        $mail = new OrderConfirmation($supporter);
        $this->assertSame('Thank you! Your Founding Contributor certificate', $mail->envelope()->subject);
        $mail->assertSeeInText('**Founding Contributor** certificate is attached to this email');
        $this->assertCount(1, $mail->attachments());
        $this->assertSame('Lunar-Society-Founding-Contributor-Certificate.pdf', $mail->attachments()[0]->as);

        $pdf = Pdf::loadView('pdf.member-certificate', ['order' => $supporter, 'certificate' => $supporter->product->certificate()])->output();
        $this->assertStringStartsWith('%PDF', $pdf);

        $donor = new Order(['amount_cents' => 2000, 'payer_first_name' => 'Bob', 'list_name' => 'Bob Donor']);
        $donor->setRelation('product', Product::firstWhere('slug', 'founding-donor'));
        $mail = new OrderConfirmation($donor);
        $this->assertSame('Thank you, Founding Donor!', $mail->envelope()->subject);
        $mail->assertSeeInHtml('Thank you, Founding Donor!');
        $mail->assertSeeInHtml('Space Jewelry Collection');
        $mail->assertSeeInHtml('published on our site after December 31st');
        $mail->assertDontSeeInHtml('certificate');
        $this->assertSame([], $mail->attachments());
    }

    public function test_admin_counts_and_filters_orders_by_class(): void
    {
        $this->seed(ProductSeeder::class);

        foreach (['founding-donor' => 'Bob Donor', 'founding-donor ' => 'Bea Donor', 'member' => 'Mia Member'] as $slug => $name) {
            Order::create([
                'product_id' => Product::firstWhere('slug', trim($slug))->id,
                'status' => OrderStatus::Paid,
                'amount_cents' => 2500,
                'email' => str_replace(' ', '.', strtolower($name)).'@example.test',
                'list_name' => $name,
                'paid_at' => now(),
            ]);
        }

        $this->actingAs(User::factory()->create());

        Livewire::test('pages::admin.orders')
            ->assertSeeInOrder(['Founding Donor', '2', 'Membership', '1'])
            ->set('tier', 'product:founding-donor')
            ->assertSee('Bob Donor')
            ->assertSee('Bea Donor')
            ->assertDontSee('Mia Member');
    }

    public function test_hero_matches_the_mock_and_labels_the_artwork(): void
    {
        $this->get('/')
            ->assertSee('Be Part of History')
            ->assertSee('Join the Lunar Society Network')
            ->assertSee('Register Today')
            ->assertSee('Prestigious Membership')
            ->assertSee('images/hero.webp', false)
            ->assertDontSee('images/hero-mobile.webp', false)
            ->assertSee('object-fill', false)
            ->assertSee('aspect-ratio: 1672 / 941', false)
            ->assertSee('id="hero-copy"', false)
            ->assertSee("Artist's concept", false);
    }

    public function test_membership_price_follows_the_2027_quarter(): void
    {
        $this->seed(ProductSeeder::class);

        foreach (['2026-12-15' => 7900, '2027-01-01' => 7900, '2027-04-01' => 5900, '2027-08-20' => 3900, '2027-10-01' => 1900, '2027-12-31' => 1900] as $date => $cents) {
            $this->travelTo(Carbon::parse($date.' 12:00', 'America/New_York'));
            $product = Product::firstWhere('slug', 'member');

            $this->assertSame($cents, $product->currentPriceCents(), $date);

            $email = "m{$date}@example.test";
            Livewire::test('pages::souvenir-checkout', ['product' => $product])
                ->set('email', $email)
                ->set('list_name', 'Jane Patriot')
                ->set('consent_terms', true)
                ->call('start')
                ->assertHasNoErrors();

            $this->assertSame($cents, Order::where('email', $email)->sole()->amount_cents, $date);
        }

        $this->travelTo(Carbon::parse('2027-05-10 12:00', 'America/New_York'));
        $this->get('/membership')->assertSee('Current price')->assertSee('Join Now – $59');
    }

    public function test_december_holiday_offer_runs_through_december_31(): void
    {
        $this->seed(ProductSeeder::class);

        $this->travelTo(Carbon::parse('2026-12-31 23:30', 'America/New_York'));
        $this->get('/membership')
            ->assertSee('Special Holiday Offer: December Holiday Membership')
            ->assertSee('Join The Lunar Society for only $19 during December 2026')
            ->assertSee('December members can renew for 2027 for only $49 instead of $79, saving $30!')
            ->assertSee(route('souvenirs.show', 'holiday-member'), false);
        $this->get('/membership/holiday-member')->assertOk()->assertSee('December Holiday Membership');

        $order = new Order(['amount_cents' => 1900, 'list_name' => 'Holly Day']);
        $order->setRelation('product', Product::firstWhere('slug', 'holiday-member'));
        $mail = new OrderConfirmation($order);
        $this->assertSame('Welcome! Your December Holiday Membership', $mail->envelope()->subject);
        $mail->assertSeeInHtml('through December 31, 2026');
        $this->assertSame('Lunar-Society-New-Member-Certificate.pdf', $mail->attachments()[0]->as);

        $this->travelTo(Carbon::parse('2027-01-01 00:30', 'America/New_York'));
        $this->get('/membership')->assertDontSee('Special Holiday Offer');
        $this->get('/membership/holiday-member')->assertNotFound();
    }

    public function test_special_lunar_package_ships_with_the_fee_and_a_member_certificate(): void
    {
        $this->seed(ProductSeeder::class);
        $product = Product::firstWhere('slug', 'special-lunar-package');

        Livewire::test('pages::souvenir-checkout', ['product' => $product])
            ->set('email', 'pkg@example.test')
            ->set('list_name', 'Pat Package')
            ->set('consent_terms', true)
            ->call('start')
            ->assertHasNoErrors();

        $order = Order::where('email', 'pkg@example.test')->sole();
        $this->assertSame([11400, 1500], [$order->amount_cents, $order->processing_fee_cents]);

        $mail = new OrderConfirmation($order);
        $this->assertSame('Welcome New Member! Your Lunar Society Network certificate', $mail->envelope()->subject);
        $mail->assertSeeInHtml('lunar meteorite dust');
        $this->assertSame('Lunar-Society-New-Member-Certificate.pdf', $mail->attachments()[0]->as);
    }

    public function test_misc_purchase_takes_the_quoted_amount_with_no_fee(): void
    {
        $this->seed(ProductSeeder::class);
        $this->fakeStripe();
        $misc = Product::firstWhere('slug', 'misc');

        $this->get('/membership/misc?category=jewelry')->assertOk()->assertSee('What are you buying?')->assertSee('Amount (USD)');

        Livewire::test('pages::souvenir-checkout', ['product' => $misc])
            ->set('email', 'buyer@example.test')
            ->set('consent_terms', true)
            ->call('start')
            ->assertHasErrors(['category', 'note', 'amount'])
            ->set('category', 'moon-lot')
            ->set('note', 'Lot 42, Sea of Tranquility')
            ->set('amount', '0.50')
            ->call('start')
            ->assertHasErrors(['amount'])
            ->set('amount', '250.75')
            ->call('start')
            ->assertHasNoErrors();

        $order = Order::where('email', 'buyer@example.test')->sole();
        $this->assertSame([25075, 0, 'moon-lot', 'Lot 42, Sea of Tranquility'], [$order->amount_cents, $order->processing_fee_cents, $order->purchase_category, $order->purchase_note]);
        $this->assertSame('Miscellaneous Purchase: Moon lot / property', $order->classLabel());

        $this->post(route('checkout.start', $order))->assertRedirect('https://checkout.stripe.com/c/pay/cs_test_1');
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/v1/checkout/sessions')
            && $request['line_items'][0]['price_data']['unit_amount'] === 25075
            && $request['line_items'][0]['price_data']['product_data']['description'] === 'Lot 42, Sea of Tranquility'
            && ! isset($request['line_items'][1])
            && isset($request['shipping_address_collection']));

        $mail = new OrderConfirmation($order);
        $this->assertSame('Thank you for your purchase', $mail->envelope()->subject);
        $mail->assertSeeInHtml('Lot 42, Sea of Tranquility');
        $this->assertSame([], $mail->attachments());
        (new SaleNotification($order))->assertSeeInHtml('Moon lot / property');
    }

    public function test_december_members_renew_in_january_through_their_personal_link(): void
    {
        $this->seed(ProductSeeder::class);
        Mail::fake();
        $holiday = Product::firstWhere('slug', 'holiday-member');
        $december = Order::create([
            'product_id' => $holiday->id,
            'status' => OrderStatus::Paid,
            'amount_cents' => 1900,
            'email' => 'holly@example.test',
            'list_name' => 'Holly Day',
            'paid_at' => now(),
        ]);
        $member = Order::create([
            'product_id' => Product::firstWhere('slug', 'member')->id,
            'status' => OrderStatus::Paid,
            'amount_cents' => 7900,
            'email' => 'max@example.test',
            'paid_at' => now(),
        ]);

        // December: nothing goes out, the renewal page is closed.
        $this->artisan('lunar:send-renewal-offers')->expectsOutputToContain('closed');
        Mail::assertNothingQueued();
        $this->get('/membership/holiday-renewal')->assertNotFound();

        $this->travelTo(Carbon::parse('2027-01-01 09:00', 'America/New_York'));
        $this->artisan('lunar:send-renewal-offers')->expectsOutputToContain('1 renewal offers queued');
        $this->artisan('lunar:send-renewal-offers')->expectsOutputToContain('0 renewal offers queued');
        Mail::assertQueued(RenewalOffer::class, fn ($mail) => $mail->hasTo('holly@example.test') && $mail->order->is($december));
        Mail::assertQueuedCount(1);

        $mail = new RenewalOffer($december);
        $this->assertSame('Renew your Lunar Society membership for only $49', $mail->envelope()->subject);
        $mail->assertSeeInHtml('Renew Now – $49');

        // The page shows the January box, not the December banner.
        $this->get('/membership')->assertSee('Joined in December?')->assertDontSee('Special Holiday Offer')->assertDontSee('2027 Membership Renewal</h2>', false);

        // Without the link the renewal checkout sends you back.
        $this->get('/membership/holiday-renewal')->assertRedirect(route('souvenirs'));
        // A tampered or non-holiday link is refused.
        $this->get(route('membership.renew', $december))->assertRedirect(route('souvenirs'))->assertSessionHas('renewal_error');
        $this->get(URL::signedRoute('membership.renew', ['order' => $member->uuid]))->assertSessionHas('renewal_error');

        $this->get($december->renewalUrl())->assertRedirect(route('souvenirs.show', 'holiday-renewal'));
        $this->get('/membership/holiday-renewal')->assertOk()->assertSee('2027 Membership Renewal')->assertSee('$49');

        Livewire::test('pages::souvenir-checkout', ['product' => Product::firstWhere('slug', 'holiday-renewal')])
            ->assertSet('email', 'holly@example.test')
            ->assertSet('list_name', 'Holly Day')
            ->set('consent_terms', true)
            ->call('start')
            ->assertHasNoErrors();

        $renewal = Order::where('renews_order_id', $december->id)->sole();
        $this->assertSame(4900, $renewal->amount_cents);
        $this->assertTrue($december->canRenew(), 'Still renewable until the renewal is paid');

        $renewal->update(['status' => OrderStatus::Paid, 'paid_at' => now()]);
        $this->assertFalse($december->canRenew());
        $this->get($december->renewalUrl())->assertSessionHas('renewal_error', 'This membership has already been renewed for 2027. Thank you!');

        $confirmation = new OrderConfirmation($renewal->fresh());
        $this->assertSame('Lunar-Society-New-Member-Certificate.pdf', $confirmation->attachments()[0]->as);

        // February: the link has expired.
        $this->travelTo(Carbon::parse('2027-02-01 09:00', 'America/New_York'));
        $this->get('/membership/holiday-renewal')->assertNotFound();
    }

    public function test_renewal_link_can_be_resent_from_the_membership_page(): void
    {
        $this->seed(ProductSeeder::class);
        Mail::fake();
        Order::create([
            'product_id' => Product::firstWhere('slug', 'holiday-member')->id,
            'status' => OrderStatus::Paid,
            'amount_cents' => 1900,
            'email' => 'holly@example.test',
            'paid_at' => now(),
        ]);

        $this->travelTo(Carbon::parse('2027-01-15 12:00', 'America/New_York'));

        Livewire::test('pages::souvenirs')
            ->set('renewEmail', 'nobody@example.test')
            ->call('sendRenewalLink')
            ->assertSet('renewSent', true)
            ->assertSee('If that email joined in December');
        Mail::assertNothingQueued();

        Livewire::test('pages::souvenirs')
            ->set('renewEmail', 'holly@example.test')
            ->call('sendRenewalLink')
            ->assertSet('renewSent', true);
        Mail::assertQueued(RenewalOffer::class, fn ($mail) => $mail->hasTo('holly@example.test'));
    }

    public function test_open_contribution_thanks_small_gifts_and_makes_big_ones_lifetime(): void
    {
        $this->seed(ProductSeeder::class);
        $this->fakeStripe();
        $open = Product::firstWhere('slug', 'open-contribution');

        $this->get('/membership/open-contribution')->assertOk()->assertSee('Amount (USD)')->assertSee('Honorary Lifetime Membership');

        Livewire::test('pages::souvenir-checkout', ['product' => $open])
            ->set('email', 'small@example.test')
            ->set('consent_terms', true)
            ->set('amount', '9.99')
            ->call('start')
            ->assertHasErrors(['amount' => 'min'])
            ->set('amount', '25')
            ->call('start')
            ->assertHasNoErrors();

        $small = Order::where('email', 'small@example.test')->sole();
        $this->assertSame([2500, 0, null], [$small->amount_cents, $small->processing_fee_cents, $small->purchase_category]);
        $this->assertFalse($small->isLifetime());
        $this->assertFalse($small->needsShipping());
        $mail = new OrderConfirmation($small);
        $this->assertSame('Thank you for your contribution!', $mail->envelope()->subject);
        $mail->assertSeeInHtml('Your contribution of');
        $this->assertSame([], $mail->attachments());

        Livewire::test('pages::souvenir-checkout', ['product' => $open])
            ->set('email', 'big@example.test')
            ->set('consent_terms', true)
            ->set('amount', '250')
            ->call('start')
            ->assertHasNoErrors();

        $big = Order::where('email', 'big@example.test')->sole();
        $this->assertTrue($big->isLifetime());
        $this->post(route('checkout.start', $big))->assertRedirect('https://checkout.stripe.com/c/pay/cs_test_1');
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/v1/checkout/sessions')
            && $request['line_items'][0]['price_data']['unit_amount'] === 25000
            && isset($request['shipping_address_collection']));

        $mail = new OrderConfirmation($big);
        $this->assertSame('Welcome, Honorary Lifetime Member!', $mail->envelope()->subject);
        $mail->assertSeeInHtml('Luna Dust sample');
        $this->assertSame('Lunar-Society-Honorary-Lifetime-Member-Certificate.pdf', $mail->attachments()[0]->as);
        (new SaleNotification($big))->assertSeeInHtml('mail the Luna Dust package');
    }

    public function test_luna_bucks_get_serial_numbers_a_scrip_and_a_membership(): void
    {
        $this->seed(ProductSeeder::class);
        Mail::fake();
        $luna = Product::firstWhere('slug', 'luna-bucks');
        $this->assertSame(40000, $luna->currentPriceCents());

        $orders = collect(['a@example.test', 'b@example.test'])->map(fn ($email) => Order::create([
            'product_id' => $luna->id,
            'status' => OrderStatus::Pending,
            'amount_cents' => 40000,
            'email' => $email,
            'list_name' => 'Luna Buyer',
            'hold_expires_at' => now()->addMinutes(30),
        ]));

        foreach ($orders as $order) {
            app(CompleteOrder::class)->handle($order, $this->stripeSession($order->uuid, 40000, 'paid', ['id' => 'cs_test_'.$order->id, 'payment_intent' => 'pi_test_'.$order->id]));
        }

        $this->assertSame(['LS-000001', 'LS-000002'], $orders->map(fn ($o) => $o->fresh()->lunaSerialLabel())->all());

        $mail = new OrderConfirmation($orders[1]->fresh());
        $this->assertSame('Your 1,000 Luna Bucks and complimentary membership', $mail->envelope()->subject);
        $mail->assertSeeInHtml('LS-000002');
        $this->assertSame(['Luna-Bucks-LS-000002.pdf', 'Lunar-Society-New-Member-Certificate.pdf'], array_map(fn ($a) => $a->as, $mail->attachments()));
        $this->assertStringStartsWith('%PDF', OrderConfirmation::lunaBucksPdf($orders[1]->fresh()));
    }

    public function test_moon_acreage_is_digital_with_a_membership(): void
    {
        $this->seed(ProductSeeder::class);
        $acreage = Product::firstWhere('slug', 'moon-acreage');

        $this->get('/membership/moon-acreage')->assertOk()->assertSee('Four lots of lunar acreage')->assertDontSee('+ $15');

        Livewire::test('pages::souvenir-checkout', ['product' => $acreage])
            ->set('email', 'lots@example.test')
            ->set('list_name', 'Lou Lot')
            ->set('consent_terms', true)
            ->call('start')
            ->assertHasNoErrors();

        $order = Order::where('email', 'lots@example.test')->sole();
        $this->assertSame([9900, 0], [$order->amount_cents, $order->processing_fee_cents]);
        $this->assertFalse($order->needsShipping());

        $mail = new OrderConfirmation($order);
        $this->assertSame('Welcome! Your Moon Acreage Package', $mail->envelope()->subject);
        $mail->assertSeeInHtml('four lots of lunar acreage');
        $this->assertSame('Lunar-Society-New-Member-Certificate.pdf', $mail->attachments()[0]->as);
        (new SaleNotification($order))->assertSeeInHtml('four lots');
    }

    public function test_fund_page_and_admin_contacts_export(): void
    {
        $this->seed(ProductSeeder::class);

        $this->get('/fallen-astronauts-fund')
            ->assertOk()
            ->assertSee('Fallen Astronauts')
            ->assertSee('5%')
            ->assertSee('$500')
            ->assertSee('$20,000')
            ->assertSee('501(c)(3)');
        $this->get('/membership')->assertSee(route('fund'), false);

        Order::create([
            'product_id' => Product::firstWhere('slug', 'supporter')->id,
            'status' => OrderStatus::Paid,
            'amount_cents' => 4900,
            'email' => 'sam@example.test',
            'payer_first_name' => 'Sam',
            'payer_last_name' => 'Giver',
            'list_name' => 'Sam Giver',
            'marketing_opt_in' => true,
            'paid_at' => now(),
        ]);

        $this->get(route('admin.exports.contacts'))->assertRedirect();

        $this->actingAs(User::factory()->create());
        $csv = $this->get(route('admin.exports.contacts'))->assertOk()->streamedContent();
        $this->assertStringContainsString('"Paid at",Name,Email,Phone,"Membership number",Offering,"Amount (USD)"', $csv);
        $this->assertStringContainsString('"Sam Giver",sam@example.test,,,Contributor,49.00', $csv);
        $this->assertStringEndsWith(",yes\n", $csv);

        Livewire::test('pages::admin.orders')->assertSee('Fallen Astronauts Fund (5%)')->assertSee('$2.45');
    }
}
