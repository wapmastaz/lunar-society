<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Exceptions\SoldOutException;
use App\Models\Order;
use App\Models\Product;
use App\Models\Tier;
use Illuminate\Support\Facades\DB;

/**
 * Founder slot accounting. A tier's capacity is shared between paid orders
 * and pending orders holding an unexpired reservation, so a slot can never
 * be sold twice and every captured payment is guaranteed a number.
 */
class Registry
{
    /**
     * Names that need the couple/family add-on.
     */
    public static function requiresCoupleAddon(string $name): bool
    {
        return (bool) preg_match('/(&|\band\b|\bfamily\b)/i', $name);
    }

    /**
     * Slot price plus any couple/family add-on, before the processing fee.
     */
    public function priceFor(Tier $tier, bool $coupleAddon): int
    {
        return $tier->price_cents + ($coupleAddon ? (int) config('lunar.couple_addon_cents') : 0);
    }

    /**
     * What the buyer pays for a slot: price, add-on and the flat processing fee.
     */
    public function totalFor(Tier $tier, bool $coupleAddon): int
    {
        return $this->priceFor($tier, $coupleAddon) + self::processingFeeCents();
    }

    public static function processingFeeCents(): int
    {
        return max(0, (int) config('lunar.processing_fee_cents'));
    }

    /**
     * Contributions that ship carry the processing fee; the others don't. A misc
     * purchase is paid at the price quoted, with nothing added.
     */
    public static function feeFor(Product $product): int
    {
        return $product->ships && ! $product->isOpenAmount() ? self::processingFeeCents() : 0;
    }

    public static function processingFeeLabel(): string
    {
        return '$'.number_format(self::processingFeeCents() / 100);
    }

    /**
     * "$15 ($5 for the Fallen Astronauts Education Fund and $10 for shipping and handling)".
     */
    public static function feeExplained(): string
    {
        return self::processingFeeLabel().' ('.config('lunar.fee_note').')';
    }

    /**
     * Create a pending order that holds one slot in the tier.
     *
     * The couple/family add-on applies when the buyer asks for it or the
     * name clearly needs it, whichever the form sent.
     *
     * @param  array{email: string, plaque_name: string, buyer_name?: string|null, phone?: string|null, address_line1?: string|null, address_line2?: string|null, city?: string|null, country?: string|null, state?: string|null, postal_code?: string|null, marketing_opt_in?: bool, couple_addon?: bool, listener_handle?: string|null, show_full_name?: bool, consent_text?: string|null, ip_address?: string|null}  $data
     *
     * @throws SoldOutException
     */
    public function reserve(Tier $tier, array $data): Order
    {
        return DB::transaction(function () use ($tier, $data) {
            $tier = Tier::query()->lockForUpdate()->findOrFail($tier->id);

            if ($tier->occupyingOrders()->count() >= $tier->capacity()) {
                throw new SoldOutException("{$tier->name} slots are sold out.");
            }

            $couple = ($data['couple_addon'] ?? false) || self::requiresCoupleAddon($data['plaque_name']);

            return Order::create([
                'tier_id' => $tier->id,
                'status' => OrderStatus::Pending,
                'amount_cents' => $this->totalFor($tier, $couple),
                'processing_fee_cents' => self::processingFeeCents(),
                'email' => $data['email'],
                'buyer_name' => $data['buyer_name'] ?? null,
                'phone' => $data['phone'] ?? null,
                'address_line1' => $data['address_line1'] ?? null,
                'address_line2' => $data['address_line2'] ?? null,
                'city' => $data['city'] ?? null,
                'country' => $data['country'] ?? null,
                'state' => $data['state'] ?? null,
                'postal_code' => $data['postal_code'] ?? null,
                'marketing_opt_in' => $data['marketing_opt_in'] ?? false,
                'plaque_name' => $data['plaque_name'],
                'couple_addon' => $couple,
                'listener_handle' => $data['listener_handle'] ?? null,
                'show_full_name' => $data['show_full_name'] ?? false,
                'consent_text' => $data['consent_text'] ?? config('lunar.consent_spelling')."\n".config('lunar.consent_terms'),
                'consented_at' => now(),
                'hold_expires_at' => now()->addMinutes((int) config('lunar.hold_minutes')),
                'ip_address' => $data['ip_address'] ?? null,
            ]);
        });
    }

    /**
     * Create a pending souvenir order (no slot, no capacity limit).
     *
     * A Barter Sales product's price is paid outside this site, so the order only charges the fee.
     *
     * @param  array{email: string, list_name?: string|null, show_full_name?: bool, marketing_opt_in?: bool, ip_address?: string|null, renews_order_id?: int|null}  $data
     */
    public function reserveSouvenir(Product $product, array $data): Order
    {
        return Order::create([
            'product_id' => $product->id,
            'status' => OrderStatus::Pending,
            'amount_cents' => ($product->barter ? 0 : $product->currentPriceCents()) + self::feeFor($product),
            'processing_fee_cents' => self::feeFor($product),
            'email' => $data['email'],
            'list_name' => $product->listing ? ($data['list_name'] ?? null) : null,
            'show_full_name' => $data['show_full_name'] ?? false,
            'marketing_opt_in' => $data['marketing_opt_in'] ?? false,
            'consent_text' => config('lunar.consent_terms'),
            'consented_at' => now(),
            'hold_expires_at' => now()->addMinutes((int) config('lunar.hold_minutes')),
            'ip_address' => $data['ip_address'] ?? null,
            'renews_order_id' => $data['renews_order_id'] ?? null,
        ]);
    }

    /**
     * Create a pending miscellaneous purchase at the amount the buyer was quoted.
     *
     * Also used for open contributions, which carry no category or note.
     *
     * @param  array{email: string, category?: string|null, note?: string|null, amount_cents: int, list_name?: string|null, show_full_name?: bool, marketing_opt_in?: bool, ip_address?: string|null}  $data
     */
    public function reserveMisc(Product $product, array $data): Order
    {
        return Order::create([
            'product_id' => $product->id,
            'status' => OrderStatus::Pending,
            'amount_cents' => $data['amount_cents'],
            'processing_fee_cents' => 0,
            'purchase_category' => $data['category'] ?? null,
            'purchase_note' => $data['note'] ?? null,
            'list_name' => $data['list_name'] ?? null,
            'show_full_name' => $data['show_full_name'] ?? false,
            'email' => $data['email'],
            'marketing_opt_in' => $data['marketing_opt_in'] ?? false,
            'consent_text' => config('lunar.consent_terms'),
            'consented_at' => now(),
            'hold_expires_at' => now()->addMinutes((int) config('lunar.hold_minutes')),
            'ip_address' => $data['ip_address'] ?? null,
        ]);
    }

    /**
     * Make sure a pending order still owns a slot right before capturing
     * payment. Extends an expired hold if capacity allows.
     */
    public function confirmHold(Order $order): bool
    {
        if (! $order->isFounder()) {
            return $order->status === OrderStatus::Pending;
        }

        return DB::transaction(function () use ($order) {
            $tier = Tier::query()->lockForUpdate()->findOrFail($order->tier_id);
            $order->refresh();

            if ($order->status !== OrderStatus::Pending && $order->status !== OrderStatus::Expired) {
                return false;
            }

            if (! $order->holdIsActive() && $tier->occupyingOrders($order->id)->count() >= $tier->capacity()) {
                $order->update(['status' => OrderStatus::Expired]);

                return false;
            }

            $order->update([
                'status' => OrderStatus::Pending,
                'hold_expires_at' => now()->addMinutes((int) config('lunar.hold_minutes')),
            ]);

            return true;
        });
    }

    /**
     * Give a paid founder order the lowest free number in its tier.
     */
    public function assignSlot(Order $order): int
    {
        return DB::transaction(function () use ($order) {
            $tier = Tier::query()->lockForUpdate()->findOrFail($order->tier_id);

            $n = $this->nextFreeSlot($tier) ?? throw new SoldOutException("No free number left in {$tier->name}.");
            $order->update(['slot_number' => $n]);

            return $n;
        });
    }

    /**
     * Lowest unassigned number in the tier, for the engraving preview.
     * The real number is assigned when payment is captured.
     */
    public function nextFreeSlot(Tier $tier): ?int
    {
        $taken = Order::query()
            ->where('tier_id', $tier->id)
            ->whereNotNull('slot_number')
            ->pluck('slot_number')
            ->flip();

        for ($n = $tier->slot_start; $n <= $tier->slot_end; $n++) {
            if (! isset($taken[$n])) {
                return $n;
            }
        }

        return null;
    }

    /**
     * Mark expired holds so their slots return to the pool.
     */
    public function expireHolds(): int
    {
        app(Contest::class)->expireHolds();

        return Order::query()
            ->where('status', OrderStatus::Pending)
            ->where('hold_expires_at', '<=', now())
            ->update(['status' => OrderStatus::Expired]);
    }

    /**
     * Total paid founder slots across all tiers.
     */
    public function claimedTotal(): int
    {
        return Order::query()->paid()->whereNotNull('tier_id')->count();
    }
}
