<?php

namespace App\Http\Controllers;

use App\Actions\CompleteOrder;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Services\Contest;
use App\Services\Stripe;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;

/**
 * Backup path for payments (buyer closed the tab before returning from Stripe),
 * the path for delayed payment methods, and the only path for refunds made in
 * the Stripe dashboard.
 */
class StripeWebhookController extends Controller
{
    public function __invoke(Request $request, Stripe $stripe, CompleteOrder $complete, Contest $contest): Response
    {
        if (! $stripe->verifyWebhook($request->getContent(), $request->header('Stripe-Signature'))) {
            return response('invalid signature', 400);
        }

        $event = $request->json()->all();
        $object = Arr::get($event, 'data.object', []);

        match (Arr::get($event, 'type')) {
            'checkout.session.completed', 'checkout.session.async_payment_succeeded' => $this->paid($object, $complete),
            'charge.refunded' => $this->refunded($object, $contest),
            default => null,
        };

        return response('ok');
    }

    /**
     * @param  array<string, mixed>  $session
     */
    protected function paid(array $session, CompleteOrder $complete): void
    {
        $order = Order::firstWhere('uuid', Arr::get($session, 'client_reference_id'));

        if ($order && ! $order->isPaid()) {
            $complete->handle($order, $session);
        }
    }

    /**
     * Full refunds release the slot; partial refunds (a shipping adjustment) keep it.
     *
     * @param  array<string, mixed>  $charge
     */
    protected function refunded(array $charge, Contest $contest): void
    {
        $intent = Arr::get($charge, 'payment_intent');
        $order = $intent ? Order::firstWhere('stripe_payment_intent_id', $intent) : null;

        if (! $order || (int) Arr::get($charge, 'amount_refunded') < $order->amount_cents) {
            return;
        }

        $order->update([
            'status' => OrderStatus::Refunded,
            'refunded_at' => now(),
            'slot_number' => null,
        ]);

        $contest->release($order);
    }
}
