<?php

namespace Tests\Feature\Lunar;

use App\Enums\OrderStatus;
use App\Jobs\SubscribeToBeehiiv;
use App\Mail\OrderConfirmation;
use App\Mail\SaleNotification;
use App\Models\Order;
use App\Models\Product;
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

class CheckoutTest extends TestCase
{
    use InteractsWithRegistry, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpRegistry();
        Mail::fake();
        Queue::fake([SubscribeToBeehiiv::class]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function application(array $overrides = []): array
    {
        return array_merge([
            'plaque_name' => 'Jane Patriot',
            'buyer_name' => 'Jane Patriot',
            'email' => 'jane@example.test',
            'phone' => '(561) 555-0100',
            'address_line1' => '100 Ocean Blvd',
            'address_line2' => 'Apt 4',
            'city' => 'Delray Beach',
            'state' => 'FL',
            'postal_code' => '33445',
            'us_citizen' => true,
            'consent_terms' => true,
            'consent_spelling' => true,
            'signature' => 'Jane Patriot',
        ], $overrides);
    }

    protected function fill($component, array $fields)
    {
        foreach ($fields as $key => $value) {
            $component->set($key, $value);
        }

        return $component;
    }

    public function test_registration_form_validates_every_field(): void
    {
        Livewire::test('pages::claim')
            ->assertSee('Registration and Enrollment')
            ->assertSee('Only US Citizens')
            ->assertSee('B: Beta ($149)')
            ->assertSee('Holiday Gift Delivery Notice')
            ->call('reserve')
            ->assertHasErrors([
                'plaque_name' => 'required', 'buyer_name' => 'required', 'email' => 'required', 'phone' => 'required',
                'address_line1' => 'required', 'city' => 'required', 'state' => 'required',
                'postal_code' => 'required', 'us_citizen' => 'accepted', 'consent_terms' => 'accepted',
                'consent_spelling' => 'accepted', 'signature' => 'required',
            ])
            ->set('plaque_name', 'John 🚀 Doe')
            ->set('postal_code', '1234')
            ->set('state', 'ZZ')
            ->call('reserve')
            ->assertHasErrors(['plaque_name' => 'regex', 'postal_code' => 'regex', 'state' => 'in'])
            ->assertSet('step', 1);

        $this->assertSame(0, Order::count());
    }

    public function test_addresses_outside_the_us_take_a_free_text_region(): void
    {
        $component = Livewire::test('pages::claim')->set('country', 'GB')->assertSee('State / Province / Region');

        $this->fill($component, $this->application(['country' => 'GB', 'state' => 'Greater London', 'postal_code' => 'SW1A 1AA', 'phone' => '+44 20 7946 0000']))
            ->set('country', 'GB')
            ->set('state', 'Greater London')
            ->set('postal_code', 'SW1A 1AA')
            ->call('reserve')
            ->assertHasNoErrors();

        $this->assertSame(['GB', 'Greater London', 'SW1A 1AA'], [Order::sole()->country, Order::sole()->state, Order::sole()->postal_code]);
    }

    public function test_couple_names_force_the_add_on(): void
    {
        Livewire::test('pages::claim')
            ->set('plaque_name', 'The Jon Doe Family')
            ->assertSet('couple_addon', true)
            ->set('couple_addon', false)
            ->assertSet('couple_addon', true)
            ->assertHasErrors('couple_addon');
    }

    public function test_application_reserves_a_slot_with_server_side_price(): void
    {
        $component = Livewire::test('pages::claim', ['tier' => 'alpha'])->assertSet('tierCode', 'alpha');

        $this->fill($component, $this->application(['plaque_name' => 'Mr & Mrs John Doe', 'marketing_opt_in' => true]))
            ->call('reserve')
            ->assertHasNoErrors()
            ->assertSet('step', 2)
            ->assertSee('Secure payment');

        $order = Order::sole();
        $this->assertSame(OrderStatus::Pending, $order->status);
        $this->assertSame(24400, $order->amount_cents);
        $this->assertSame('Jane Patriot', $order->buyer_name);
        $this->assertSame(
            ['100 Ocean Blvd', 'Apt 4', 'Delray Beach', 'FL', '33445', 'US', '(561) 555-0100'],
            [$order->address_line1, $order->address_line2, $order->city, $order->state, $order->postal_code, $order->country, $order->phone],
        );
        $this->assertTrue($order->marketing_opt_in);
        $this->assertNotNull($order->consented_at);
        $this->assertStringContainsString('United States citizen', $order->consent_text);
        $this->assertStringContainsString('unaffiliated with Donald J. Trump', $order->consent_text);
        $this->assertStringContainsString('Signed: Jane Patriot', $order->consent_text);
    }

    public function test_going_back_from_payment_releases_the_hold(): void
    {
        $component = $this->fill(Livewire::test('pages::claim', ['tier' => 'alpha']), $this->application())
            ->call('reserve')
            ->assertSet('step', 2);

        $component->call('back')->assertSet('step', 1)->assertSet('orderUuid', null);

        $this->assertSame(OrderStatus::Expired, Order::sole()->status);
    }

    public function test_reloading_keeps_the_answers_and_the_payment_step(): void
    {
        $this->fill(Livewire::test('pages::claim'), ['plaque_name' => 'Jane Patriot', 'email' => 'jane@example.test', 'city' => 'Delray Beach']);

        Livewire::test('pages::claim')
            ->assertSet('plaque_name', 'Jane Patriot')
            ->assertSet('email', 'jane@example.test')
            ->assertSet('city', 'Delray Beach')
            ->assertSet('step', 1);

        $this->fill(Livewire::test('pages::claim', ['tier' => 'alpha']), $this->application())->call('reserve')->assertSet('step', 2);
        $uuid = Order::sole()->uuid;

        Livewire::test('pages::claim')->assertSet('step', 2)->assertSet('orderUuid', $uuid)->assertSet('tierCode', 'alpha');

        // Once paid, the next visit starts a fresh form.
        Order::sole()->update(['status' => OrderStatus::Paid, 'paid_at' => now()]);

        Livewire::test('pages::claim')->assertSet('step', 1)->assertSet('orderUuid', null)->assertSet('plaque_name', '');
    }

    public function test_newsletter_only_for_buyers_who_opt_in(): void
    {
        $this->fakeStripe();
        $order = app(Registry::class)->reserve($this->tier('standard'), ['email' => 'no@example.test', 'plaque_name' => 'Jane Patriot']);

        $this->post(route('checkout.start', $order));
        $this->get(route('checkout.return', $order))->assertRedirect(route('orders.show', $order));

        $this->assertTrue($order->fresh()->isPaid());
        Queue::assertNotPushed(SubscribeToBeehiiv::class);
    }

    public function test_sold_out_tier_cannot_be_preselected(): void
    {
        foreach (range(1, 50) as $n) {
            $this->paidOrder('alpha');
        }

        Livewire::test('pages::claim', ['tier' => 'alpha'])->assertSet('tierCode', 'standard');
        $this->get('/')->assertSee('ALPHA FOUNDING MEMBERSHIP (TIER I) SLOTS SOLD OUT');
    }

    public function test_full_stripe_flow_marks_order_paid_and_sends_confirmation(): void
    {
        $this->fakeStripe();
        $order = app(Registry::class)->reserve($this->tier('standard'), ['email' => 'jane@example.test', 'plaque_name' => 'Jane Patriot', 'marketing_opt_in' => true]);

        $this->post(route('checkout.start', $order))->assertRedirect('https://checkout.stripe.com/c/pay/cs_test_1');
        $this->assertSame('cs_test_1', $order->fresh()->stripe_session_id);

        $this->get(route('checkout.return', $order).'?session_id=cs_test_1')->assertRedirect(route('orders.show', $order));

        $order->refresh();
        $this->assertSame(OrderStatus::Paid, $order->status);
        $this->assertSame(51, $order->slot_number);
        $this->assertSame('pi_test_1', $order->stripe_payment_intent_id);
        $this->assertSame('Jane', $order->payer_first_name);
        $this->assertSame('Q Patriot', $order->payer_last_name);
        $this->assertTrue($order->locks_at->between(now()->addHours(47), now()->addHours(49)));

        Mail::assertQueued(OrderConfirmation::class, fn ($mail) => $mail->hasTo('jane@example.test') && $mail->order->slot_number === 51);
        Mail::assertQueued(SaleNotification::class, function ($mail) {
            $mail->assertSeeInHtml('New payment: Beta Founding Membership (Tier II)');
            $mail->assertSeeInHtml('pi_test_1');

            return $mail->hasTo(config('lunar.notify_email'))
                && str_starts_with($mail->envelope()->subject, 'New payment: Beta Founding Membership (Tier II), $164.00');
        });
        Queue::assertPushed(SubscribeToBeehiiv::class);

        $this->get(route('orders.show', $order))->assertSee('#051')->assertSee('Welcome, Founder');

        Http::assertSent(fn ($request) => $request->method() === 'POST'
            && str_ends_with($request->url(), '/v1/checkout/sessions')
            && $request['client_reference_id'] === $order->uuid
            && $request['customer_email'] === 'jane@example.test'
            && $request['line_items'][0]['price_data']['unit_amount'] == 14900
            && $request['line_items'][1]['price_data']['unit_amount'] == 1500
            && $request['expires_at'] >= now()->addMinutes(30)->getTimestamp()
            && ! isset($request['shipping_address_collection']));
    }

    public function test_returning_twice_completes_once(): void
    {
        $this->fakeStripe();
        $order = app(Registry::class)->reserve($this->tier('standard'), ['email' => 'jane@example.test', 'plaque_name' => 'Jane Patriot']);

        $this->post(route('checkout.start', $order));
        $this->get(route('checkout.return', $order));
        $this->get(route('checkout.return', $order));
        $this->post(route('checkout.start', $order))->assertRedirect(route('orders.show', $order));

        Mail::assertQueued(OrderConfirmation::class, 1);
        Mail::assertQueued(SaleNotification::class, 1);
    }

    public function test_an_open_session_is_reused_instead_of_charging_twice(): void
    {
        $this->fakeStripe(paymentStatus: 'unpaid');
        $order = app(Registry::class)->reserve($this->tier('standard'), ['email' => 'jane@example.test', 'plaque_name' => 'Jane Patriot']);

        $this->post(route('checkout.start', $order));
        $this->post(route('checkout.start', $order))->assertRedirect('https://checkout.stripe.com/c/pay/cs_test_1');

        Http::assertSentCount(2); // one create, one lookup
        $this->get(route('checkout.return', $order))->assertRedirect(route('orders.show', $order));
        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
    }

    public function test_amount_mismatch_does_not_mark_paid(): void
    {
        $this->fakeStripe(100);
        $order = app(Registry::class)->reserve($this->tier('standard'), ['email' => 'jane@example.test', 'plaque_name' => 'Jane Patriot']);

        $this->post(route('checkout.start', $order));
        $this->get(route('checkout.return', $order));

        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);
        Mail::assertNothingQueued();
    }

    public function test_payment_is_refused_when_the_hold_lapsed_and_tier_filled(): void
    {
        $this->fakeStripe();
        $order = app(Registry::class)->reserve($this->tier('alpha'), ['email' => 'jane@example.test', 'plaque_name' => 'Jane Patriot']);

        $this->travel(40)->minutes();
        foreach (range(1, 50) as $n) {
            $this->paidOrder('alpha');
        }

        $this->post(route('checkout.start', $order))
            ->assertRedirect(route('claim', 'alpha'))
            ->assertSessionHas('payment_error', fn ($m) => str_contains($m, 'You have not been charged'));
        Http::assertNothingSent();
    }

    public function test_checkout_waits_politely_until_stripe_keys_are_set(): void
    {
        config(['services.stripe.secret' => null]);
        Http::fake();
        $order = app(Registry::class)->reserve($this->tier('standard'), ['email' => 'jane@example.test', 'plaque_name' => 'Jane Patriot']);

        $this->post(route('checkout.start', $order))
            ->assertRedirect(route('claim', 'standard'))
            ->assertSessionHas('payment_error', 'Card payments open soon. Please check back shortly.');
        Http::assertNothingSent();
    }

    public function test_pebble_mode_asks_stripe_for_a_shipping_address(): void
    {
        config(['lunar.pebble_included' => true]);
        $this->fakeStripe();
        $order = app(Registry::class)->reserve($this->tier('standard'), ['email' => 'jane@example.test', 'plaque_name' => 'Jane Patriot']);

        $this->post(route('checkout.start', $order));

        Http::assertSent(fn ($request) => $request->method() === 'POST'
            && $request['shipping_address_collection']['allowed_countries'] === ['US']);
    }

    public function test_payment_step_shows_the_stripe_button(): void
    {
        $order = app(Registry::class)->reserve($this->tier('standard'), ['email' => 'jane@example.test', 'plaque_name' => 'Jane Patriot']);

        session(['claim.order' => $order->uuid]);

        Livewire::test('pages::claim')->assertSet('step', 2)
            ->assertSee(route('checkout.start', $order))
            ->assertSee('Pay securely $164.00')
            ->assertDontSee('PayPal');
    }

    public function test_stripe_webhook_rejects_bad_signatures_and_pays_abandoned_checkouts(): void
    {
        config(['services.stripe.webhook_secret' => 'whsec_test']);
        $order = app(Registry::class)->reserve($this->tier('standard'), ['email' => 'jane@example.test', 'plaque_name' => 'Jane Patriot']);
        $session = $this->stripeSession($order->uuid, $order->amount_cents);

        $this->postStripeEvent('checkout.session.completed', $session, 'whsec_wrong')->assertStatus(400);
        $this->assertFalse($order->fresh()->isPaid());

        $this->postStripeEvent('checkout.session.completed', $session)->assertOk();
        $this->postStripeEvent('checkout.session.completed', $session)->assertOk();

        $order->refresh();
        $this->assertTrue($order->isPaid());
        $this->assertSame('cs_test_1', $order->stripe_session_id);
        $this->assertSame(51, $order->slot_number);
        Mail::assertQueued(OrderConfirmation::class, 1);
    }

    public function test_webhook_on_a_newer_api_version_still_records_the_shipping_address(): void
    {
        config(['services.stripe.webhook_secret' => 'whsec_test', 'lunar.offerings.moon-dust-sample' => 99]);
        $this->seed(ProductSeeder::class);
        $order = app(Registry::class)->reserveSouvenir(Product::firstWhere('slug', 'moon-dust-sample'), ['email' => 'dust@example.test']);

        $session = $this->stripeSession($order->uuid, $order->amount_cents, extra: [
            'shipping_details' => null,
            'collected_information' => ['shipping_details' => [
                'name' => 'Dusty Rhodes',
                'address' => ['line1' => '1 Main St', 'line2' => null, 'city' => 'Boca Raton', 'state' => 'FL', 'postal_code' => '33445', 'country' => 'US'],
            ]],
        ]);
        unset($session['shipping_details']);

        $this->postStripeEvent('checkout.session.completed', $session)->assertOk();

        $order->refresh();
        $this->assertTrue($order->isPaid());
        $this->assertSame('Boca Raton', $order->shipping['address']['admin_area_2']);
        $this->assertSame('Dusty Rhodes', $order->shipping['name']['full_name']);
    }

    public function test_full_stripe_refund_releases_the_slot_but_partial_does_not(): void
    {
        config(['services.stripe.webhook_secret' => 'whsec_test']);
        $order = $this->paidOrder('standard', ['stripe_payment_intent_id' => 'pi_9', 'amount_cents' => 16400]);

        $this->postStripeEvent('charge.refunded', ['payment_intent' => 'pi_9', 'amount_refunded' => 1000])->assertOk();
        $this->assertSame(OrderStatus::Paid, $order->fresh()->status);

        $this->postStripeEvent('charge.refunded', ['payment_intent' => 'pi_9', 'amount_refunded' => 16400])->assertOk();
        $this->assertSame(OrderStatus::Refunded, $order->fresh()->status);
        $this->assertNull($order->fresh()->slot_number);
    }

    public function test_confirmation_email_renders_with_certificate(): void
    {
        $order = $this->paidOrder('alpha', ['plaque_name' => 'Jane Patriot', 'payer_first_name' => 'Jane']);

        $mail = new OrderConfirmation($order->load('tier'));
        $mail->assertSeeInHtml('Dear Jane');
        $mail->assertSeeInHtml('#001 of 1,000');
        $mail->assertSeeInHtml('is not affiliated with');
        $this->assertCount(1, $mail->attachments());

        $pdf = Pdf::loadView('pdf.certificate', ['order' => $order])->output();
        $this->assertStringStartsWith('%PDF', $pdf);
    }
}
