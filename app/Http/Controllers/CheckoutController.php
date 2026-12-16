<?php

namespace App\Http\Controllers;

use App\Actions\CompleteOrder;
use App\Models\Order;
use App\Services\Registry;
use App\Services\Stripe;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Log;

/**
 * Sends the buyer to Stripe's hosted Checkout page and back.
 */
class CheckoutController extends Controller
{
    public function __construct(protected Stripe $stripe, protected Registry $registry) {}

    /**
     * POST from the payment step: open (or reopen) the order's Stripe Checkout page.
     */
    public function start(Order $order, CompleteOrder $complete): RedirectResponse
    {
        if ($order->isPaid()) {
            return redirect()->route('orders.show', $order);
        }

        if (! Stripe::configured()) {
            return $this->backWithError($order, 'Card payments open soon. Please check back shortly.');
        }

        try {
            // An earlier session for this order: finish it if it was paid, reuse it if still open.
            if ($order->stripe_session_id) {
                $session = $this->stripe->retrieveSession($order->stripe_session_id);

                if (($session['payment_status'] ?? null) === 'paid') {
                    $complete->handle($order, $session);

                    return redirect()->route('orders.show', $order);
                }

                if (($session['status'] ?? null) === 'open' && $order->holdIsActive()) {
                    return redirect()->away($session['url']);
                }
            }

            if (! $this->registry->confirmHold($order)) {
                return $this->backWithError($order, 'Sorry, your reserved slot was released and this tier is now full. You have not been charged.');
            }

            $session = $this->stripe->createCheckoutSession(
                $order,
                route('checkout.return', $order).'?session_id={CHECKOUT_SESSION_ID}',
                $this->cancelUrl($order),
            );
        } catch (RequestException $e) {
            Log::error('Stripe checkout failed', ['order' => $order->uuid, 'body' => $e->response->json()]);

            return $this->backWithError($order, 'We could not open the secure payment page. You have not been charged. Please try again.');
        }

        $order->update(['stripe_session_id' => $session['id']]);

        return redirect()->away($session['url']);
    }

    /**
     * Stripe sends the buyer here after paying. The webhook is the backup if they never arrive.
     */
    public function return(Order $order, CompleteOrder $complete): RedirectResponse
    {
        if (! $order->isPaid() && $order->stripe_session_id && Stripe::configured()) {
            try {
                $complete->handle($order, $this->stripe->retrieveSession($order->stripe_session_id));
            } catch (RequestException $e) {
                // The order page polls; the webhook will finish the order.
                Log::warning('Stripe session lookup failed on return', ['order' => $order->uuid, 'body' => $e->response->json()]);
            }
        }

        return redirect()->route('orders.show', $order);
    }

    protected function cancelUrl(Order $order): string
    {
        return match (true) {
            $order->isFounder() => route('claim', $order->tier->code),
            $order->isContest() => route('moonbase'),
            default => route('souvenirs.show', $order->product),
        };
    }

    protected function backWithError(Order $order, string $message): RedirectResponse
    {
        return redirect()->to($this->cancelUrl($order))->with('payment_error', $message);
    }
}
