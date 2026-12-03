<?php

namespace Tests\Feature\Lunar;

use App\Enums\OrderStatus;
use App\Http\Controllers\CheckoutController;
use App\Mail\OrderConfirmation;
use App\Mail\SaleNotification;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\Registry;
use Barryvdh\DomPDF\Facade\Pdf;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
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
            ->assertSee('Become a Supporter')
            ->assertSee('$49')
            ->assertSee('Become a Member')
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
            ->assertSee('Be Part of')
            ->assertSee('Support our mission for Galactic Peace and No Wars in Space')
            ->assertSeeInOrder(['Founding Donor', '$20', 'published after December 31st', 'Become a Founding Donor', 'Supporter', '$49', 'personalized gold e-certificate', 'Become a Supporter', 'New Member', '$79', 'Become a Member'])
            ->assertSee('Founding Supporter')
            ->assertDontSee('+ $15');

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
        $this->get('/membership/supporter')->assertSee('Supporters list')->assertSee('Founding Supporter')->assertDontSee('+ $15');
        $this->get('/membership/member')->assertSee('membership certificate')->assertSee('New Members list')->assertDontSee('+ $15');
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
        $this->assertSame('Thank you! Your Founding Supporter certificate', $mail->envelope()->subject);
        $mail->assertSeeInText('**Founding Supporter** certificate is attached to this email');
        $this->assertCount(1, $mail->attachments());
        $this->assertSame('Lunar-Society-Founding-Supporter-Certificate.pdf', $mail->attachments()[0]->as);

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
            ->assertSeeInOrder(['Founding Donor', '2', 'New Member', '1'])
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
}
