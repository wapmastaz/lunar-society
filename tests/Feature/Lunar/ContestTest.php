<?php

namespace Tests\Feature\Lunar;

use App\Actions\CompleteOrder;
use App\Enums\OrderStatus;
use App\Exceptions\ContestException;
use App\Mail\ContestPlayerLink;
use App\Mail\ContestReferralAward;
use App\Mail\OrderConfirmation;
use App\Models\ContestSelection;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\Contest;
use App\Services\Registry;
use App\Services\Stripe;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Tests\Concerns\InteractsWithRegistry;
use Tests\TestCase;

class ContestTest extends TestCase
{
    use InteractsWithRegistry, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpRegistry();
        $this->seed(ProductSeeder::class);
        Carbon::setTestNow('2026-12-16 12:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /** A paid Annual Membership with its member number. */
    protected function member(string $email = 'ann@example.test'): Order
    {
        $order = Order::create([
            'product_id' => Product::firstWhere('slug', 'member')->id,
            'status' => OrderStatus::Paid,
            'amount_cents' => 7900,
            'email' => $email,
            'paid_at' => now(),
        ]);
        $order->assignMemberNumber();

        return $order->fresh();
    }

    /** Pay an order through CompleteOrder, as the Stripe return does. */
    protected function pay(Order $order): Order
    {
        app(CompleteOrder::class)->handle($order, $this->stripeSession($order->uuid, $order->amount_cents, 'paid', [
            'id' => 'cs_test_'.$order->id,
            'payment_intent' => 'pi_test_'.$order->id,
        ]));

        return $order->fresh();
    }

    protected function register(array $overrides = []): Order
    {
        return app(Contest::class)->register(array_merge([
            'member_order' => null,
            'join' => false,
            'full_name' => 'Ann Player',
            'email' => 'ann@example.test',
            'quadrant' => 42,
            'choose' => true,
            'package' => 5,
        ], $overrides));
    }

    public function test_paid_members_get_one_number_per_email_and_old_members_are_backfilled(): void
    {
        Mail::fake();
        $old = Order::create(['product_id' => Product::firstWhere('slug', 'holiday-member')->id, 'status' => OrderStatus::Paid, 'amount_cents' => 1900, 'email' => 'old@example.test', 'paid_at' => now()->subDays(3)]);
        $donor = Order::create(['product_id' => Product::firstWhere('slug', 'founding-donor')->id, 'status' => OrderStatus::Paid, 'amount_cents' => 2000, 'email' => 'donor@example.test', 'paid_at' => now()->subDays(2)]);
        $founder = $this->paidOrder('alpha', ['email' => 'founder@example.test', 'paid_at' => now()->subDay()]);

        $this->artisan('lunar:assign-member-numbers')->expectsOutputToContain('2 member numbers assigned');
        $this->artisan('lunar:assign-member-numbers')->expectsOutputToContain('0 member numbers assigned');

        $this->assertSame('LSN-000001', $old->fresh()->memberNumberLabel());
        $this->assertSame('LSN-000002', $founder->fresh()->memberNumberLabel());
        $this->assertNull($donor->fresh()->member_number);

        // A new membership on payment; the same email keeps its number.
        $pending = Order::create(['product_id' => Product::firstWhere('slug', 'member')->id, 'status' => OrderStatus::Pending, 'amount_cents' => 7900, 'email' => 'OLD@example.test']);
        $this->assertSame(1, $this->pay($pending)->member_number);

        $fresh = Order::create(['product_id' => Product::firstWhere('slug', 'member')->id, 'status' => OrderStatus::Pending, 'amount_cents' => 7900, 'email' => 'new@example.test']);
        $this->assertSame(3, $this->pay($fresh)->member_number);

        Mail::assertQueued(OrderConfirmation::class, fn ($m) => $m->order->is($fresh) && $m->render() && str_contains($m->render(), 'LSN-000003'));
        $this->assertSame(3, Order::parseMemberNumber('lsn-000003'));
        $this->assertSame(3, Order::parseMemberNumber('3'));
        $this->assertNull(Order::parseMemberNumber('abc'));
    }

    public function test_closed_contest_shows_the_teaser_and_refuses_every_action(): void
    {
        config(['contest.open' => false]);

        $this->get('/moonbase')->assertOk()
            ->assertSee('Opens Soon')
            ->assertSee('The Virtual')
            ->assertSee('Moon Base Game!')
            ->assertSee('More details about participation, membership requirements, contest rules, and prizes will be announced soon.')
            ->assertSee('Stay tuned for updates!')
            ->assertDontSee('moonMap(', false)
            ->assertDontSee('$1,500')
            ->assertDontSee('Grand Prize');
        $this->get('/moonbase/rules')->assertRedirect(route('moonbase'));
        $this->get('/moonbase/map.json')->assertOk()->assertJson(['open' => 10000, 'total' => 10000, 'reserved' => []]);

        $this->expectException(ContestException::class);
        $this->register(['member_order' => $this->member()]);
    }

    public function test_member_registers_holds_a_quadrant_pays_and_picks_the_rest(): void
    {
        config(['contest.open' => true]);
        Mail::fake();
        $member = $this->member();

        $this->get('/moonbase')->assertOk()->assertSee('Win a Trip to')->assertSee('moonMap(', false)->assertSee('Save $1,000')
            ->assertSee('not affiliated with, sponsored or endorsed by NASA');
        $this->get('/moonbase/rules')->assertOk()->assertSee('Official Rules')->assertSee('sponsored solely by The Lunar Society');

        // Wrong email for the number.
        Livewire::test('pages::moonbase')
            ->set('memberNumber', $member->memberNumberLabel())->set('email', 'someone@example.test')
            ->set('fullName', 'Ann Player')->set('choose', true)->set('quadrant', 42)->set('package', 5)->set('acceptRules', true)
            ->call('start')
            ->assertHasErrors('memberNumber');

        Livewire::test('pages::moonbase')
            ->set('memberNumber', 'lsn '.$member->member_number)->set('email', 'Ann@Example.test')
            ->set('fullName', 'Ann Player')->set('choose', true)->set('quadrant', 42)->set('package', 5)->set('acceptRules', true)->set('age', '44')
            ->call('start')
            ->assertHasNoErrors()
            ->assertSee('is held for you while you pay')
            ->assertSee('$120.00');

        $order = Order::whereNotNull('contest_player_id')->sole();
        $this->assertSame(12000, $order->amount_cents);
        $this->assertSame(1000, $order->contest_choice_cents);
        $this->assertSame('Moon Base Contest: 5 selections', $order->itemLabel());
        $this->get('/moonbase/map.json')->assertJson(['reserved' => [42]]);

        // Someone else can't take the held quadrant.
        try {
            $this->register(['email' => 'bob@example.test', 'member_order' => $this->member('bob@example.test')]);
            $this->fail('Expected the held quadrant to be refused.');
        } catch (ContestException $e) {
            $this->assertStringContainsString('Z-00042 is already taken', $e->getMessage());
        }

        $order = $this->pay($order);
        $player = $order->contestPlayer;
        $this->assertSame(OrderStatus::Paid, $order->status);
        $this->assertSame($member->member_number, $player->member_number);
        $this->assertSame(44, $player->age);
        $this->assertSame(4, $player->credits());
        $this->assertSame(ContestSelection::CONFIRMED, ContestSelection::firstWhere('quadrant', 42)->status);
        Mail::assertQueued(OrderConfirmation::class, function ($m) use ($order) {
            $html = $m->render();

            return $m->order->is($order) && str_contains($m->envelope()->subject, "You're a Moon Base Contest player")
                && str_contains($html, 'Z-00042') && str_contains($html, 'Selections left to pick:</strong> 4');
        });

        // The player page needs its signed link.
        $this->get(route('moonbase.player', $player))->assertForbidden();
        $this->get($player->dashboardUrl())->assertOk()->assertSee('Ann Player')->assertSee('Z-00042');

        Livewire::test('pages::moonbase-player', ['player' => $player])
            ->set('quadrant', 42)->call('review')->call('pick')->assertHasErrors('quadrant')
            ->set('quadrant', 10001)->call('review')->assertHasErrors('quadrant')
            ->set('quadrant', 7)->call('review')->assertSee('This cannot be changed')->call('pick')->assertHasNoErrors();

        $this->assertSame(3, $player->fresh()->credits());
        $this->assertSame([7, 42], app(Contest::class)->reservedQuadrants());

        // Out of credits.
        foreach ([8, 9, 10] as $q) {
            app(Contest::class)->pick($player, $q);
        }
        $this->expectExceptionMessage('no selections left');
        app(Contest::class)->pick($player, 11);
    }

    public function test_join_and_play_charges_the_membership_and_the_entry_together(): void
    {
        config(['contest.open' => true, 'services.stripe.secret' => 'sk_test_123']);
        Mail::fake();

        $order = $this->register(['join' => true, 'choose' => false, 'email' => 'new@example.test', 'package' => 1]);
        $this->assertSame(1900 + 2500, $order->amount_cents);
        $this->assertSame('holiday-member', $order->contestMembership->slug);

        Http::fake(['api.stripe.com/v1/checkout/sessions' => Http::response(['id' => 'cs_test_9', 'url' => 'https://checkout.stripe.com/x'])]);
        app(Stripe::class)->createCheckoutSession($order, 'https://x/ok', 'https://x/cancel');
        Http::assertSent(fn ($r) => $r['line_items'][0]['price_data']['unit_amount'] === 1900
            && $r['line_items'][1]['price_data']['unit_amount'] === 2500
            && str_contains($r['line_items'][1]['price_data']['product_data']['name'], 'Moon Base Contest: 1 selection'));

        $order = $this->pay($order);
        $this->assertNotNull($order->member_number);
        $this->assertSame($order->member_number, $order->contestPlayer->member_number);
        $this->assertSame(0, $order->contestPlayer->credits());
        $this->assertTrue($order->canRenew());
        $this->assertSame('New Member', $order->certificate()['title']);
        Mail::assertQueued(OrderConfirmation::class, fn ($m) => count($m->attachments()) === 1 && str_contains($m->render(), 'Welcome to The Lunar Society'));
    }

    public function test_expired_holds_release_the_quadrant_and_a_late_payment_becomes_a_credit(): void
    {
        config(['contest.open' => true]);
        Mail::fake();
        $order = $this->register(['member_order' => $this->member()]);

        $this->travel(40)->minutes();
        app(Registry::class)->expireHolds();
        $this->assertSame([], app(Contest::class)->reservedQuadrants());
        $this->assertSame(OrderStatus::Expired, $order->fresh()->status);

        $order = $this->pay($order->fresh());
        $this->assertSame(5, $order->contestPlayer->credits());
    }

    public function test_every_fifth_paying_referral_earns_one_free_selection(): void
    {
        config(['contest.open' => true]);
        Mail::fake();
        $host = $this->pay($this->register(['member_order' => $this->member('host@example.test'), 'email' => 'host@example.test', 'quadrant' => 1, 'package' => 1]))->contestPlayer;

        foreach (range(1, 5) as $i) {
            $email = "friend{$i}@example.test";
            $order = $this->register(['member_order' => $this->member($email), 'email' => $email, 'quadrant' => 100 + $i, 'package' => 1, 'referral_code' => strtolower($host->referral_code)]);
            $this->pay($order);

            if ($i === 1) {
                // A second package from the same friend doesn't count again.
                $this->pay(app(Contest::class)->buyMore($order->contestPlayer, 5));
            }
        }

        $host->refresh();
        $this->assertSame(5, $host->referrals()->count());
        $this->assertSame(1, $host->referral_awards);
        $this->assertSame(1, $host->credits());
        Mail::assertQueued(ContestReferralAward::class, 1);
        $this->assertSame('referral', app(Contest::class)->pick($host, 500)->source);
    }

    public function test_refund_all_returns_contest_money_only_and_clears_the_map(): void
    {
        config(['contest.open' => true, 'services.stripe.secret' => 'sk_test_123']);
        Mail::fake();
        $member = $this->pay($this->register(['member_order' => $this->member(), 'choose' => false]));
        $joined = $this->pay($this->register(['join' => true, 'choose' => false, 'email' => 'new@example.test', 'package' => 1]));

        Http::fake(['api.stripe.com/v1/refunds' => Http::response(['id' => 're_1', 'status' => 'succeeded'])]);
        $this->actingAs(User::factory()->create());

        Livewire::test('pages::admin.contest')
            ->assertSee('Moon Base Contest')
            ->assertSee('$135.00') // 110 + 25
            ->assertSee('$30.00') // 6 selections x $5
            ->set('refundConfirm', 'yes')->call('refundAll')->assertHasErrors('refundConfirm')
            ->set('refundConfirm', 'REFUND ALL')->call('refundAll')->assertHasNoErrors();

        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/refunds') && $r['payment_intent'] === 'pi_test_'.$member->id && (int) $r['amount'] === 11000);
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/refunds') && $r['payment_intent'] === 'pi_test_'.$joined->id && (int) $r['amount'] === 2500);

        $this->assertSame(OrderStatus::Refunded, $member->fresh()->status);
        $this->assertSame(OrderStatus::Paid, $joined->fresh()->status); // the membership stays
        $this->assertNotNull($joined->fresh()->contest_refunded_at);
        $this->assertSame([], app(Contest::class)->reservedQuadrants());
        $this->assertSame(0, app(Contest::class)->stats()['players']);
    }

    public function test_admin_pages_and_exports_need_a_login_and_players_can_get_a_new_link(): void
    {
        config(['contest.open' => true]);
        Mail::fake();
        $player = $this->pay($this->register(['member_order' => $this->member()]))->contestPlayer;

        $this->get(route('admin.contest'))->assertRedirect();
        $this->get(route('admin.exports.contest-players'))->assertRedirect();

        $this->actingAs(User::factory()->create());
        $players = $this->get(route('admin.exports.contest-players'))->assertOk()->streamedContent();
        $this->assertStringContainsString('"Ann Player",ann@example.test,'.$player->memberNumberLabel(), $players);
        $quadrants = $this->get(route('admin.exports.contest-selections'))->assertOk()->streamedContent();
        $this->assertStringContainsString('Z-00042,confirmed,purchase,"Ann Player"', $quadrants);

        Livewire::test('pages::moonbase')->set('linkEmail', 'nobody@example.test')->call('sendLink')->assertSet('linkSent', true);
        Mail::assertNotQueued(ContestPlayerLink::class);
        Livewire::test('pages::moonbase')->set('linkEmail', 'ANN@example.test')->call('sendLink');
        Mail::assertQueued(ContestPlayerLink::class, fn ($m) => $m->hasTo('ann@example.test') && str_contains($m->render(), 'moonbase/me/'));
    }

    public function test_cash_prize_grows_with_players_and_is_capped(): void
    {
        $this->assertSame(0, Contest::cashPrizeCents(99));
        $this->assertSame(500000, Contest::cashPrizeCents(100));
        $this->assertSame(1500000, Contest::cashPrizeCents(350));
        $this->assertSame(2500000, Contest::cashPrizeCents(500));
        $this->assertSame(2500000, Contest::cashPrizeCents(5000));
        $this->assertSame(13, Contest::acresPerQuadrant());
    }

    public function test_holiday_members_must_renew_to_play_after_december(): void
    {
        Mail::fake();
        config(['contest.open' => true]);
        $holiday = Order::create(['product_id' => Product::firstWhere('slug', 'holiday-member')->id, 'status' => OrderStatus::Paid, 'amount_cents' => 1900, 'email' => 'hol@example.test', 'paid_at' => now()]);
        $this->artisan('lunar:assign-member-numbers');
        $holiday = $holiday->fresh();

        // Still December: they can play.
        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-28', 'America/New_York'));
        $this->assertNotNull($this->register(['member_order' => $holiday, 'email' => 'hol@example.test']));

        // January, not renewed: refused with the renewal price.
        $this->travelTo(\Illuminate\Support\Carbon::parse('2027-01-05', 'America/New_York'));
        try {
            $this->register(['member_order' => $holiday, 'email' => 'hol@example.test', 'quadrant' => 43]);
            $this->fail('Expected the unrenewed holiday member to be refused.');
        } catch (ContestException $e) {
            $this->assertStringContainsString('$49 renewal', $e->getMessage());
        }

        // Renewed: they can play.
        Order::create(['product_id' => Product::firstWhere('slug', 'holiday-renewal')->id, 'status' => OrderStatus::Paid, 'amount_cents' => 4900, 'email' => 'hol@example.test', 'paid_at' => now(), 'renews_order_id' => $holiday->id]);
        $this->assertNotNull($this->register(['member_order' => $holiday->fresh(), 'email' => 'hol@example.test', 'quadrant' => 44]));
    }

    public function test_without_the_choice_fee_zones_are_drawn_at_random_when_payment_lands(): void
    {
        config(['contest.open' => true]);
        Mail::fake();

        Livewire::test('pages::moonbase')
            ->set('memberNumber', $this->member()->memberNumberLabel())->set('email', 'ann@example.test')
            ->set('fullName', 'Ann Player')->set('package', 5)->set('acceptRules', true)
            ->call('start')
            ->assertHasNoErrors()
            ->assertSee('drawn at random')
            ->assertSee('$110.00');

        $order = Order::whereNotNull('contest_player_id')->sole();
        $this->assertSame(11000, $order->amount_cents);
        $this->assertSame(0, $order->contest_choice_cents);
        $this->assertSame(1, ContestSelection::where('status', ContestSelection::HELD)->count());

        $order = $this->pay($order);
        $player = $order->contestPlayer;
        $zones = $player->selections()->where('status', ContestSelection::CONFIRMED)->pluck('quadrant');
        $this->assertCount(5, $zones);
        $this->assertCount(5, $zones->unique());
        $this->assertSame(0, $player->credits());
        $this->assertSame(['assigned'], $player->selections()->pluck('source')->unique()->all());
        $zones->each(fn ($z) => $this->assertTrue(Contest::isValidQuadrant($z)));
        Mail::assertQueued(OrderConfirmation::class, fn ($m) => str_contains($m->render(), 'drawn at random'));
    }

    public function test_random_zones_never_collide_with_taken_ones_and_a_lapsed_hold_is_still_assigned(): void
    {
        config(['contest.open' => true, 'contest.grid' => ['columns' => 3, 'rows' => 1], 'contest.sections' => 1, 'contest.open_sections' => 1]);
        Mail::fake();
        $contest = app(Contest::class);

        $this->register(['member_order' => $this->member('a@example.test'), 'email' => 'a@example.test', 'choose' => false, 'package' => 1, 'quadrant' => null]);
        $order = $this->register(['member_order' => $this->member('b@example.test'), 'email' => 'b@example.test', 'choose' => false, 'package' => 1, 'quadrant' => null]);

        $this->travel(40)->minutes();
        $contest->expireHolds();
        $this->assertSame([], $contest->reservedQuadrants());

        $order = $this->pay($order->fresh());
        $this->assertCount(1, $order->contestPlayer->selections);
        $this->assertSame(0, $order->contestPlayer->credits());
    }

    public function test_a_player_who_buys_more_can_choose_for_the_fee_and_is_otherwise_assigned(): void
    {
        config(['contest.open' => true]);
        Mail::fake();
        $player = $this->pay($this->register(['member_order' => $this->member()]))->contestPlayer;

        $more = app(Contest::class)->buyMore($player, 5, null, true);
        $this->assertSame(12000, $more->amount_cents);
        $this->pay($more);
        $this->assertSame(4 + 5, $player->fresh()->credits());

        $plain = app(Contest::class)->buyMore($player, 5);
        $this->assertSame(11000, $plain->amount_cents);
        $this->pay($plain);
        $this->assertSame(9, $player->fresh()->credits());
        $this->assertSame(5, $player->selections()->where('source', 'assigned')->count());
    }

    public function test_join_and_play_uses_the_new_year_combo_after_the_december_offer(): void
    {
        config(['contest.open' => true]);
        $this->seed(\Database\Seeders\ProductSeeder::class);

        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-30 12:00', 'America/New_York'));
        $this->assertSame('holiday-member', Contest::joinMembership()->slug);

        $this->travelTo(\Illuminate\Support\Carbon::parse('2027-01-02 12:00', 'America/New_York'));
        $this->assertSame('new-year-combo', Contest::joinMembership()->slug);
        $order = $this->register(['join' => true, 'choose' => false, 'email' => 'new@example.test', 'package' => 1]);
        $this->assertSame(5800 + 2500, $order->amount_cents);

        $this->travelTo(\Illuminate\Support\Carbon::parse('2027-07-01 12:00', 'America/New_York'));
        $this->assertSame('member', Contest::joinMembership()->slug);
    }

    public function test_game_landing_page_explains_the_combo_and_the_home_page_offers_two_paths(): void
    {
        $this->seed(\Database\Seeders\ProductSeeder::class);

        $this->get('/game')->assertOk()
            ->assertSee('Be a')->assertSee('You must be a Lunar Society member to play')
            ->assertSee('New Year Combo Special')->assertSee('$83')->assertSee('$104')->assertSee('June 30, 2027')
            ->assertSee('How to register');

        $this->get('/')->assertOk()
            ->assertSee('Join Our 1,000 Founders List')
            ->assertSee('Already Registered? Click Here to Play Our Game')
            ->assertSee('Be a Gamer');
    }

    public function test_a_paid_entry_reveals_the_assigned_zones_and_acknowledges_the_player(): void
    {
        config(['contest.open' => true]);
        Mail::fake();
        $order = $this->register(['member_order' => $this->member(), 'choose' => false, 'quadrant' => null, 'package' => 5]);

        // The held zone stays private until the payment is confirmed.
        $this->get(route('orders.show', $order))->assertOk()->assertDontSee('zoneDraw(', false)->assertDontSee('Confirmed player');

        $order = $this->pay($order);
        $zones = $order->contestPlayer->selections()->where('order_id', $order->id)->orderBy('id')->pluck('quadrant')->all();
        $this->assertCount(5, $zones);
        $this->assertMatchesRegularExpression('/^MB-[0-9A-F]{8}$/', $order->confirmationNumber());

        // The draw stops on exactly the zones the server assigned.
        $this->get(route('orders.show', $order))->assertOk()
            ->assertSee('zoneDraw(', false)->assertSee('zones: '.\Illuminate\Support\Js::from($zones), false)
            ->assertSee('Confirmed player')->assertSee($order->confirmationNumber())
            ->assertSee('LSN-000001')->assertSee('What to do next');

        Mail::assertQueued(OrderConfirmation::class, fn ($m) => str_contains($html = $m->render(), $order->confirmationNumber())
            && str_contains($html, 'Confirmed player') && str_contains($html, 'What happens next'));

        // Staff can look it up, in any case.
        $this->actingAs(User::factory()->create());
        Livewire::test('pages::admin.orders')->set('search', strtolower($order->confirmationNumber()))->assertSee('Ann Player')
            ->set('search', 'MB-00000000')->assertDontSee('Ann Player');

        $order->update(['contest_refunded_at' => now()]);
        $this->get(route('orders.show', $order))->assertOk()->assertSee('Your game entry was refunded')->assertDontSee('Confirmed player');
    }

    public function test_a_player_who_paid_to_choose_sees_their_zone_without_a_draw(): void
    {
        config(['contest.open' => true]);
        Mail::fake();
        $order = $this->pay($this->register(['member_order' => $this->member(), 'package' => 1]));

        $this->get(route('orders.show', $order))->assertOk()
            ->assertSee('Your chosen zone')->assertSee('Z-00042')->assertDontSee('zoneDraw(', false);
        Mail::assertQueued(OrderConfirmation::class, fn ($m) => ! str_contains($m->render(), 'drawn at random'));
    }

    public function test_game_pages_explain_the_draw_and_what_players_receive(): void
    {
        config(['contest.open' => true]);

        foreach (['/game', '/moonbase'] as $url) {
            $this->get($url)->assertOk()
                ->assertSee('How your zone is assigned')->assertSee('Try a sample draw')->assertSee('It does not reserve a zone')
                ->assertSee('Acknowledgement of your player status')->assertSee('A confirmation number')->assertSee('Further instructions');
        }
    }

    public function test_confirmation_emails_can_be_copied_to_an_owner_address(): void
    {
        config(['contest.open' => true, 'lunar.confirmation_bcc' => 'owner@example.test, second@example.test']);
        Mail::fake();
        $order = $this->pay($this->register(['member_order' => $this->member()]));

        Mail::assertQueued(OrderConfirmation::class, fn ($m) => $m->order->is($order) && $m->hasBcc('owner@example.test') && $m->hasBcc('second@example.test'));

        config(['lunar.confirmation_bcc' => '']);
        $this->assertSame([], (new OrderConfirmation($order))->envelope()->bcc);
    }
}
