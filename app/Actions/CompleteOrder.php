<?php

namespace App\Actions;

use App\Enums\OrderStatus;
use App\Jobs\SubscribeToBeehiiv;
use App\Mail\OrderConfirmation;
use App\Mail\SaleNotification;
use App\Models\Order;
use App\Services\Contest;
use App\Services\Registry;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Turn a paid Stripe Checkout session into a paid order. Safe to call more
 * than once for the same order (the return URL and the webhook may both arrive).
 */
class CompleteOrder
{
    public function __construct(protected Registry $registry, protected Contest $contest) {}

    /**
     * @param  array<string, mixed>  $session  Checkout Session object from Stripe.
     */
    public function handle(Order $order, array $session): bool
    {
        if (Arr::get($session, 'payment_status') !== 'paid') {
            return false;
        }

        if (Arr::get($session, 'client_reference_id') !== $order->uuid) {
            Log::critical('Stripe session belongs to another order', ['order' => $order->uuid, 'session' => Arr::get($session, 'id')]);

            return false;
        }

        $paidCents = (int) Arr::get($session, 'amount_total');

        if ($paidCents !== $order->amount_cents) {
            Log::critical('Stripe payment amount mismatch', [
                'order' => $order->uuid,
                'expected' => $order->amount_cents,
                'paid' => $paidCents,
            ]);

            return false;
        }

        $completed = DB::transaction(function () use ($order, $session) {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($order->isPaid()) {
                return false;
            }

            [$first, $last] = self::splitName((string) Arr::get($session, 'customer_details.name'));

            $order->update([
                'status' => OrderStatus::Paid,
                'stripe_session_id' => Arr::get($session, 'id'),
                'stripe_payment_intent_id' => self::id(Arr::get($session, 'payment_intent')),
                'payer_first_name' => $first,
                'payer_last_name' => $last,
                // Pinned API calls carry shipping_details; webhooks on newer API versions
                // (2025-03-31 onward) carry it under collected_information.
                'shipping' => self::shipping(Arr::get($session, 'shipping_details') ?? Arr::get($session, 'collected_information.shipping_details')),
                'paid_at' => now(),
                'locks_at' => $order->isFounder() ? now()->addHours((int) config('lunar.name_lock_hours')) : null,
                'hold_expires_at' => null,
            ]);

            if ($order->isFounder()) {
                $this->registry->assignSlot($order);
            }

            if ($order->isMemberRecord()) {
                $order->assignMemberNumber();
            }

            if ($order->isContest()) {
                $this->contest->confirm($order);
            }

            // Luna Bucks scrip numbers run LS-000001 and up, in payment order.
            if ($order->product?->slug === 'luna-bucks' && ! $order->luna_serial) {
                $last = Order::query()->lockForUpdate()->max('luna_serial');
                $order->update(['luna_serial' => (int) $last + 1]);
            }

            return true;
        });

        if ($completed) {
            $order->refresh();
            Mail::to($order->email)->queue(new OrderConfirmation($order));

            if ($office = config('lunar.notify_email')) {
                Mail::to($office)->queue(new SaleNotification($order));
            }

            // Newsletter only for buyers who ticked the permission box.
            if ($order->marketing_opt_in) {
                SubscribeToBeehiiv::dispatch($order->email);
            }

            if ($order->contestPlayer && $order->contestPlayer->paidOrders()->count() === 1) {
                $this->contest->awardReferrals($order->contestPlayer);
            }
        }

        return true;
    }

    /**
     * "Jane Q Patriot" -> ["Jane", "Q Patriot"].
     *
     * @return array{0: string|null, 1: string|null}
     */
    protected static function splitName(string $name): array
    {
        $parts = preg_split('/\s+/', trim($name), 2) ?: [];

        return [($parts[0] ?? '') ?: null, ($parts[1] ?? '') ?: null];
    }

    /**
     * An expandable Stripe field is either an id or the expanded object.
     */
    protected static function id(mixed $value): ?string
    {
        return is_array($value) ? ($value['id'] ?? null) : ($value ?: null);
    }

    /**
     * Stripe's shipping details, stored in the shape the shipping export already reads.
     *
     * @param  array<string, mixed>|null  $details
     * @return array<string, mixed>|null
     */
    protected static function shipping(?array $details): ?array
    {
        if (! $details) {
            return null;
        }

        return [
            'name' => ['full_name' => Arr::get($details, 'name')],
            'address' => [
                'address_line_1' => Arr::get($details, 'address.line1'),
                'address_line_2' => Arr::get($details, 'address.line2'),
                'admin_area_2' => Arr::get($details, 'address.city'),
                'admin_area_1' => Arr::get($details, 'address.state'),
                'postal_code' => Arr::get($details, 'address.postal_code'),
                'country_code' => Arr::get($details, 'address.country'),
            ],
        ];
    }
}
