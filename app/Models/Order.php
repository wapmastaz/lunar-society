<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $uuid
 * @property int|null $tier_id
 * @property int|null $product_id
 * @property OrderStatus $status
 * @property int $amount_cents
 * @property string $email
 * @property string|null $buyer_name
 * @property string|null $plaque_name
 * @property string|null $list_name
 * @property bool $couple_addon
 * @property string|null $listener_handle
 * @property bool $show_full_name
 * @property string|null $consent_text
 * @property Carbon|null $consented_at
 * @property string|null $payer_first_name
 * @property string|null $payer_last_name
 * @property array<string, mixed>|null $shipping
 * @property int|null $slot_number
 * @property Carbon|null $hold_expires_at
 * @property string|null $paypal_order_id
 * @property string|null $paypal_capture_id
 * @property string|null $stripe_session_id
 * @property string|null $stripe_payment_intent_id
 * @property Carbon|null $paid_at
 * @property Carbon|null $locks_at
 * @property Carbon|null $refunded_at
 * @property string|null $purchase_category
 * @property string|null $purchase_note
 * @property int|null $renews_order_id
 * @property Carbon|null $renewal_offer_sent_at
 * @property int|null $luna_serial
 * @property-read Tier|null $tier
 * @property-read Product|null $product
 */
class Order extends Model
{
    use HasUuids;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'couple_addon' => 'boolean',
            'marketing_opt_in' => 'boolean',
            'show_full_name' => 'boolean',
            'shipping' => 'array',
            'consented_at' => 'datetime',
            'hold_expires_at' => 'datetime',
            'paid_at' => 'datetime',
            'locks_at' => 'datetime',
            'refunded_at' => 'datetime',
            'renewal_offer_sent_at' => 'datetime',
        ];
    }

    /**
     * @return list<string>
     */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    /**
     * @return BelongsTo<Tier, $this>
     */
    public function tier(): BelongsTo
    {
        return $this->belongsTo(Tier::class);
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @param  Builder<Order>  $query
     */
    public function scopePaid(Builder $query): void
    {
        $query->where('status', OrderStatus::Paid);
    }

    public function isFounder(): bool
    {
        return $this->tier_id !== null;
    }

    public function isPaid(): bool
    {
        return $this->status === OrderStatus::Paid;
    }

    /**
     * An open contribution big enough for Honorary Lifetime Membership and a Luna Dust package.
     */
    public function isLifetime(): bool
    {
        return $this->product?->slug === 'open-contribution'
            && $this->amount_cents >= (int) config('lunar.lifetime_from_cents');
    }

    /**
     * The e-certificate emailed with this order, if any.
     *
     * @return array{title: string, file: string}|null
     */
    public function certificate(): ?array
    {
        if ($this->isLifetime()) {
            return ['title' => 'Honorary Lifetime Member', 'file' => 'Honorary-Lifetime-Member'];
        }

        return $this->product?->certificate();
    }

    /** "LS-000001" on a Luna Bucks scrip. */
    public function lunaSerialLabel(): ?string
    {
        return $this->luna_serial ? sprintf('LS-%06d', $this->luna_serial) : null;
    }

    /** Mailed something: the product ships, or a lifetime contribution's Luna Dust package. */
    public function needsShipping(): bool
    {
        return (bool) $this->product?->ships || $this->isLifetime();
    }

    /**
     * A paid December holiday membership that has not been renewed yet.
     */
    public function canRenew(): bool
    {
        return $this->isPaid()
            && $this->product?->slug === 'holiday-member'
            && ! self::query()->paid()->where('renews_order_id', $this->id)->exists();
    }

    /**
     * Personal $49 renewal link, valid through the end of the renewal window.
     */
    public function renewalUrl(): string
    {
        $until = Carbon::parse((string) config('lunar.holiday_offer.renew_until'), 'America/New_York')->endOfDay();

        return URL::temporarySignedRoute('membership.renew', $until, ['order' => $this->uuid]);
    }

    public function isLocked(): bool
    {
        return $this->locks_at !== null && $this->locks_at->isPast();
    }

    public function holdIsActive(): bool
    {
        return $this->status === OrderStatus::Pending
            && $this->hold_expires_at !== null
            && $this->hold_expires_at->isFuture();
    }

    /**
     * First name for greetings: the payer name from checkout, else the form's full name.
     */
    public function greetingName(): ?string
    {
        return $this->payer_first_name ?: (Str::of((string) $this->buyer_name)->before(' ')->trim()->value() ?: null);
    }

    /**
     * The buyer's class: the Founder tier, or the offering (Founding Donor, Contributor, ...).
     */
    public function classLabel(): string
    {
        return $this->tier ? $this->tier->name : $this->itemLabel();
    }

    public function itemLabel(): string
    {
        if ($this->tier) {
            return $this->tier->name;
        }

        if ($this->purchase_category) {
            return 'Miscellaneous Purchase: '.$this->categoryLabel();
        }

        return $this->product->name ?? 'Order';
    }

    public function categoryLabel(): ?string
    {
        return $this->purchase_category
            ? config('lunar.misc_categories.'.$this->purchase_category, $this->purchase_category)
            : null;
    }

    public function slotLabel(): ?string
    {
        return $this->slot_number ? sprintf('#%03d', $this->slot_number) : null;
    }

    public function amountLabel(): string
    {
        return '$'.number_format($this->amount_cents / 100, 2);
    }

    /**
     * Name as shown on the public Founders list.
     */
    public function publicName(): string
    {
        $name = (string) ($this->plaque_name ?? $this->list_name);

        return $this->show_full_name ? $name : self::maskName($name);
    }

    /**
     * "John Doe" -> "John D.", "Mr & Mrs John Doe" -> "Mr & Mrs John D.".
     */
    public static function maskName(string $name): string
    {
        $words = preg_split('/\s+/', trim($name)) ?: [];

        if (count($words) < 2) {
            return $name;
        }

        $last = array_pop($words);

        return implode(' ', $words).' '.Str::upper(Str::substr($last, 0, 1)).'.';
    }
}
