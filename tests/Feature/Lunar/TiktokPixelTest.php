<?php

namespace Tests\Feature\Lunar;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TiktokPixelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ProductSeeder::class);
    }

    public function test_pixel_and_events_stay_off_outside_production(): void
    {
        $this->get('/membership/member')->assertOk()->assertDontSee('ttq', false);
    }

    public function test_product_page_sends_view_content_with_content_id(): void
    {
        $this->app['env'] = 'production';

        $this->get('/membership/member')->assertOk()
            ->assertSee('ttq.load(', false)
            ->assertSee('ViewContent', false)
            ->assertSee('content_id', false)
            ->assertSee('member', false);
    }

    public function test_starting_checkout_dispatches_initiate_checkout_with_content_id(): void
    {
        \Livewire\Livewire::test('pages::souvenir-checkout', ['product' => Product::firstWhere('slug', 'member')])
            ->set('email', 'fan@example.test')
            ->set('list_name', 'Jane Patriot')
            ->set('consent_terms', true)
            ->call('start')
            ->assertHasNoErrors()
            ->assertDispatched('tiktok-initiate-checkout', fn ($name, $params) => ($params['params']['content_id'] ?? null) === 'member'
                && ($params['params']['currency'] ?? null) === 'USD');

        $this->app['env'] = 'production';
        $this->get('/membership/member')->assertSee('tiktok-initiate-checkout', false);
    }

    public function test_paid_order_page_sends_purchase_once_keyed_by_order(): void
    {
        $this->app['env'] = 'production';
        $order = Order::create(['product_id' => Product::firstWhere('slug', 'member')->id, 'status' => OrderStatus::Paid, 'amount_cents' => 7900, 'email' => 'a@example.test', 'paid_at' => now()]);

        $this->get(route('orders.show', $order))->assertOk()
            ->assertSee('Purchase', false)
            ->assertSee('content_id', false)
            ->assertSee('ttq-purchase-'.$order->uuid, false);

        $pending = Order::create(['product_id' => Product::firstWhere('slug', 'member')->id, 'status' => OrderStatus::Pending, 'amount_cents' => 7900, 'email' => 'b@example.test']);
        $this->get(route('orders.show', $pending))->assertOk()->assertDontSee('ttq-purchase-', false);
    }

    public function test_claim_page_sends_view_content_with_the_tier_as_content_id(): void
    {
        $this->seed(\Database\Seeders\TierSeeder::class);
        $this->app['env'] = 'production';

        $this->get('/claim')->assertOk()
            ->assertSee('ViewContent', false)
            ->assertSee('content_id', false)
            ->assertSee('tiktok-initiate-checkout', false);
    }
}
