<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Thin client for Stripe Checkout Sessions and webhook signatures.
 * Uses Stripe's REST API directly; the API version is pinned so the
 * session shape (shipping_details, customer_details) stays stable.
 */
class Stripe
{
    public const API_VERSION = '2024-06-20';

    public static function configured(): bool
    {
        return filled(config('services.stripe.secret'));
    }

    protected function client(): PendingRequest
    {
        $secret = (string) config('services.stripe.secret');

        if ($secret === '') {
            throw new RuntimeException('Stripe is not configured (STRIPE_SECRET is empty).');
        }

        return Http::baseUrl('https://api.stripe.com/v1')
            ->withToken($secret)
            ->withHeaders(['Stripe-Version' => self::API_VERSION])
            ->acceptJson()
            ->timeout(20);
    }

    /**
     * Start a hosted Checkout page for a pending order.
     *
     * @return array{id: string, url: string}
     */
    public function createCheckoutSession(Order $order, string $successUrl, string $cancelUrl): array
    {
        $order->loadMissing('tier', 'product');

        // Founders give their address on the registration form; items that ship collect it on Stripe.
        $needsShipping = $order->isFounder() ? (bool) config('lunar.pebble_included') : $order->needsShipping();

        $name = $order->isFounder()
            ? "{$order->tier->name} slot".($order->couple_addon ? ' + couple/family name' : '')
            : $order->itemLabel();

        $currency = strtolower((string) config('services.stripe.currency'));
        $fee = (int) $order->processing_fee_cents;
        $item = $order->amount_cents - $fee;
        $lines = [];

        // Join and play: the membership and the contest entry are separate lines.
        if ($order->contestMembership && $order->contest_membership_cents > 0) {
            $lines[] = $this->line($currency, mb_substr(config('lunar.brand').': '.$order->contestMembership->name, 0, 250), $order->contest_membership_cents);
            $item -= $order->contest_membership_cents;
            $name = 'Moon Base Contest: '.$order->contest_selections.' '.str('selection')->plural((int) $order->contest_selections);
        }

        if ($item > 0) {
            $lines[] = $this->line($currency, mb_substr(config('lunar.brand').': '.$name, 0, 250), $item, $order->purchase_note);
        }

        if ($fee > 0) {
            $lines[] = $this->line($currency, 'Processing fee: '.config('lunar.fee_note'), $fee);
        }

        $params = [
            'mode' => 'payment',
            'client_reference_id' => $order->uuid,
            'customer_email' => $order->email,
            'line_items' => $lines,
            'success_url' => $successUrl,
            'cancel_url' => $cancelUrl,
            // Stripe's minimum is 30 minutes; the slot hold outlives the session.
            'expires_at' => now()->addMinutes(31)->getTimestamp(),
            'metadata' => ['order' => $order->uuid],
            'payment_intent_data' => [
                'description' => mb_substr(config('lunar.brand').': '.$name, 0, 1000),
                'metadata' => ['order' => $order->uuid],
            ],
        ];

        if ($needsShipping) {
            $params['shipping_address_collection'] = ['allowed_countries' => config('services.stripe.ship_countries')];
        }

        $session = $this->client()->asForm()->post('/checkout/sessions', $params)->throw()->json();

        if (empty($session['id']) || empty($session['url'])) {
            throw new RuntimeException('Stripe did not return a checkout session.');
        }

        return ['id' => $session['id'], 'url' => $session['url']];
    }

    /**
     * @return array<string, mixed>
     */
    protected function line(string $currency, string $name, int $cents, ?string $description = null): array
    {
        $product = ['name' => $name];

        if ($description = trim((string) $description)) {
            $product['description'] = mb_substr($description, 0, 500);
        }

        return [
            'quantity' => 1,
            'price_data' => [
                'currency' => $currency,
                'unit_amount' => $cents,
                'product_data' => $product,
            ],
        ];
    }

    /**
     * Refund part or all of a payment.
     *
     * @param  array<string, string>  $metadata
     * @return array<string, mixed>
     */
    public function refund(string $paymentIntent, int $cents, array $metadata = []): array
    {
        return $this->client()->asForm()->post('/refunds', [
            'payment_intent' => $paymentIntent,
            'amount' => $cents,
            'metadata' => $metadata,
        ])->throw()->json();
    }

    /**
     * @return array<string, mixed>
     */
    public function retrieveSession(string $id): array
    {
        return $this->client()->get('/checkout/sessions/'.rawurlencode($id))->throw()->json();
    }

    /**
     * Check a webhook's Stripe-Signature header ("t=...,v1=...") against the raw body.
     */
    public function verifyWebhook(string $payload, ?string $header, int $tolerance = 300): bool
    {
        $secret = (string) config('services.stripe.webhook_secret');

        if ($secret === '' || ! $header) {
            return false;
        }

        $timestamp = null;
        $signatures = [];

        foreach (explode(',', $header) as $part) {
            [$key, $value] = array_pad(explode('=', trim($part), 2), 2, null);

            if ($key === 't') {
                $timestamp = (int) $value;
            } elseif ($key === 'v1' && $value) {
                $signatures[] = $value;
            }
        }

        if (! $timestamp || $signatures === [] || abs(time() - $timestamp) > $tolerance) {
            return false;
        }

        $expected = hash_hmac('sha256', $timestamp.'.'.$payload, $secret);

        foreach ($signatures as $signature) {
            if (hash_equals($expected, $signature)) {
                return true;
            }
        }

        return false;
    }
}
