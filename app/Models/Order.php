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
 * @property int|null $member_number
 * @property int|null $contest_player_id
 * @property int|null $contest_selections
 * @property int|null $contest_membership_product_id
 * @property int $contest_membership_cents
 * @property int $contest_choice_cents
 * @property Carbon|null $contest_refunded_at
 * @property-read Tier|null $tier
 * @property-read Product|null $product
 * @property-read ContestPlayer|null $contestPlayer
 * @property-read Product|null $contestMembership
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
            'contest_refunded_at' => 'datetime',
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
     * @return BelongsTo<ContestPlayer, $this>
     */
    public function contestPlayer(): BelongsTo
    {
        return $this->belongsTo(ContestPlayer::class);
    }

    /**
     * The membership bought together with a contest entry ("join and play").
     *
     * @return BelongsTo<Product, $this>
     */
    public function contestMembership(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'contest_membership_product_id');
    }

    /**
     * @param  Builder<Order>  $query
     */
    public function scopePaid(Builder $query): void
    {
        $query->where('status', OrderStatus::Paid);
    }

    /**
     * December holiday memberships, bought alone or with a contest entry.
     *
     * @param  Builder<Order>  $query
     */
    public function scopeHolidayMembers(Builder $query): void
    {
        $query->where(fn ($q) => $q
            ->whereHas('product', fn ($q) => $q->where('slug', 'holiday-member'))
            ->orWhereHas('contestMembership', fn ($q) => $q->where('slug', 'holiday-member')));
    }

    public function isHolidayMember(): bool
    {
        return $this->product?->slug === 'holiday-member' || $this->contestMembership?->slug === 'holiday-member';
    }

    public function isFounder(): bool
    {
        return $this->tier_id !== null;
    }

    /** A Moon Base Contest entry package. */
    public function isContest(): bool
    {
        return $this->contest_player_id !== null;
    }

    /** "MB-3F9A21C4", the reference a player gets for a contest entry: the random end of the order's UUID. */
    public function confirmationNumber(): ?string
    {
        return $this->isContest() ? 'MB-'.Str::upper(substr($this->uuid, -8)) : null;
    }

    /** "MB-3F9A21C4" -> "3f9a21c4", to look an order up by its confirmation number. */
    public static function parseConfirmationNumber(string $input): ?string
    {
        return preg_match('/^\s*MB[\s-]*([0-9a-f]{8})\s*$/i', $input, $m) ? Str::lower($m[1]) : null;
    }

    /** What the contest part of the order cost, without a join-and-play membership. */
    public function contestCents(): int
    {
        return $this->isContest() ? $this->amount_cents - $this->contest_membership_cents : 0;
    }

    /**
     * Makes the buyer a member: a Founder, a membership offering, a lifetime
     * contribution, or a contest entry that included a membership.
     */
    public function isMemberRecord(): bool
    {
        return $this->isFounder()
            || (bool) $this->product?->isMembership()
            || $this->isLifetime()
            || $this->contest_membership_product_id !== null;
    }

    /** "LSN-000123", the number members give to enter the Moon Base Contest. */
    public function memberNumberLabel(): ?string
    {
        return $this->member_number ? self::formatMemberNumber($this->member_number) : null;
    }

    public static function formatMemberNumber(int $number): string
    {
        return sprintf('LSN-%06d', $number);
    }

    /** "LSN-000123", "lsn 123" or "123" -> 123. */
    public static function parseMemberNumber(string $input): ?int
    {
        $digits = preg_replace('/^\s*LSN[\s-]*/i', '', trim($input));

        return ctype_digit((string) $digits) && (int) $digits > 0 ? (int) $digits : null;
    }

    /**
     * Give a paid member order its member number: the one this email already
     * has, or the next free one. Call inside a transaction.
     */
    public function assignMemberNumber(): int
    {
        if ($this->member_number) {
            return $this->member_number;
        }

        $number = self::query()->whereNotNull('member_number')
            ->whereRaw('lower(email) = ?', [mb_strtolower($this->email)])
            ->value('member_number')
            ?? (int) self::query()->lockForUpdate()->max('member_number') + 1;

        $this->update(['member_number' => $number]);

        return $number;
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

        if ($this->contestMembership) {
            return $this->contestMembership->certificate();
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
            && $this->isHolidayMember()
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

        if ($this->isContest()) {
            $n = (int) $this->contest_selections;

            return 'Moon Base Contest: '.$n.' '.str('selection')->plural($n)
                .($this->contestMembership ? ' + '.$this->contestMembership->name : '');
        }

        return $this->product->name ?? 'Order';
    }

    public function categoryLabel(): ?string
    {
        return $this->purchase_category
            ? config('lunar.misc_categories.'.$this->purchase_category, $this->purchase_category)
            : null;
    }

    /**
     * What this order is, for the TikTok Pixel: a stable content_id and a name.
     *
     * @return array{id: string, name: string}
     */
    public function trackingItem(): array
    {
        if ($this->product) {
            return ['id' => $this->product->slug, 'name' => $this->product->name];
        }

        return ['id' => $this->tier?->code ?? 'order', 'name' => $this->tier?->name ?? 'Order'];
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
