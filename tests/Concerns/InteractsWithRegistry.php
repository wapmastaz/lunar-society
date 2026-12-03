<?php

namespace Tests\Concerns;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Tier;
use Database\Seeders\TierSeeder;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;

trait InteractsWithRegistry
{
    protected function setUpRegistry(): void
    {
        $this->seed(TierSeeder::class);
    }

    protected function tier(string $code): Tier
    {
        return Tier::where('code', $code)->firstOrFail();
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function paidOrder(string $tierCode = 'standard', array $attributes = []): Order
    {
        $tier = $this->tier($tierCode);
        $slot = $attributes['slot_number'] ?? (Order::where('tier_id', $tier->id)->max('slot_number') ?? $tier->slot_start - 1) + 1;

        return Order::create(array_merge([
            'tier_id' => $tier->id,
            'status' => OrderStatus::Paid,
            'amount_cents' => $tier->price_cents,
            'email' => "founder{$slot}@example.test",
            'plaque_name' => "Founder Number{$slot}",
            'slot_number' => $slot,
            'paid_at' => now(),
            'locks_at' => now()->addHours(48),
        ], $attributes));
    }

    /**
     * A Stripe Checkout Session as the API returns it.
     *
     * @param  array<string, mixed>  $extra
     * @return array<string, mixed>
     */
    protected function stripeSession(string $orderUuid, int $amountTotal, string $paymentStatus = 'paid', array $extra = []): array
    {
        return array_merge([
            'id' => 'cs_test_1',
            'object' => 'checkout.session',
            'url' => 'https://checkout.stripe.com/c/pay/cs_test_1',
            'status' => $paymentStatus === 'paid' ? 'complete' : 'open',
            'payment_status' => $paymentStatus,
            'client_reference_id' => $orderUuid,
            'amount_total' => $amountTotal,
            'currency' => 'usd',
            'payment_intent' => 'pi_test_1',
            'customer_details' => ['name' => 'Jane Q Patriot', 'email' => 'jane@example.test'],
            'shipping_details' => null,
        ], $extra);
    }

    /**
     * Fake Stripe: creating a session returns cs_test_1; retrieving it returns it for
     * whichever order holds it, paid for $amountTotal (null: the order's own amount).
     *
     * @param  array<string, mixed>  $extra
     */
    protected function fakeStripe(?int $amountTotal = null, string $paymentStatus = 'paid', array $extra = []): void
    {
        config(['services.stripe.secret' => 'sk_test_123', 'services.stripe.webhook_secret' => 'whsec_test']);

        Http::fake(function ($request) use ($amountTotal, $paymentStatus, $extra) {
            if ($request->method() === 'POST' && str_ends_with($request->url(), '/v1/checkout/sessions')) {
                return Http::response(['id' => 'cs_test_1', 'url' => 'https://checkout.stripe.com/c/pay/cs_test_1', 'status' => 'open']);
            }

            if ($request->method() === 'GET' && str_contains($request->url(), '/v1/checkout/sessions/cs_test_1')) {
                $order = Order::firstWhere('stripe_session_id', 'cs_test_1');

                return Http::response($this->stripeSession($order->uuid, $amountTotal ?? $order->amount_cents, $paymentStatus, $extra));
            }

            return Http::response(['error' => ['message' => 'unexpected']], 404);
        });
    }

    /**
     * POST a signed Stripe webhook event.
     *
     * @param  array<string, mixed>  $object
     */
    protected function postStripeEvent(string $type, array $object, ?string $secret = 'whsec_test'): TestResponse
    {
        $payload = json_encode(['id' => 'evt_test', 'type' => $type, 'data' => ['object' => $object]]);
        $t = time();
        $signature = 't='.$t.',v1='.hash_hmac('sha256', $t.'.'.$payload, (string) $secret);

        return $this->call('POST', '/stripe/webhook', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_STRIPE_SIGNATURE' => $signature,
        ], $payload);
    }
}
