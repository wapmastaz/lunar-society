<?php

namespace App\Models;

use App\Services\Registry;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $slug
 * @property string $name
 * @property string|null $tagline
 * @property array<int, string>|null $highlights
 * @property string|null $description
 * @property int $price_cents
 * @property string|null $image_path
 * @property bool $active
 * @property bool $ships
 * @property string|null $listing
 * @property bool $barter
 */
class Product extends Model
{
    /** Public lists a product can put its buyer on. */
    public const LISTS = [
        'boosters' => 'Founding Donor list', // key kept from the Booster days, so earlier Boosters stay listed
        'followers' => 'Followers list', // retired offering, kept for past orders
        'supporters' => 'Contributors list', // key kept from the Supporter days
        'members' => 'New Members list',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['active' => 'boolean', 'ships' => 'boolean', 'barter' => 'boolean', 'highlights' => 'array'];
    }

    /**
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /** Offerings that make the buyer a member (welcome e-card and Members certificate). */
    public const MEMBERSHIPS = ['luna-bucks', 'moon-acreage', 'member', 'holiday-member', 'holiday-renewal', 'new-year-combo', 'special-lunar-package'];

    /**
     * Fixed-price offerings in page order, highest first. The Founder tiers go
     * after Luna Bucks; the open contribution and misc purchase come last.
     */
    public const PAGE_ORDER = ['luna-bucks', 'moon-acreage', 'special-lunar-package', 'member', 'supporter', 'founding-donor', 'holiday-member'];

    /** Bought through their own path (an amount form, a renewal link), never listed with the fixed offerings. */
    public const UNLISTED = ['misc', 'open-contribution', 'holiday-renewal', 'new-year-combo', 'moonbase-contest'];

    /**
     * Today's price. The 2027 Membership fee follows the quarter you join in.
     */
    public function currentPriceCents(): int
    {
        if ($this->slug !== 'member') {
            return $this->price_cents;
        }

        $today = now('America/New_York')->toDateString();
        $price = null;

        foreach ((array) config('lunar.member_price_schedule') as $from => $dollars) {
            if ($today >= $from) {
                $price = (int) round($dollars * 100);
            }
        }

        return $price ?? $this->price_cents;
    }

    public function priceLabel(): string
    {
        return '$'.number_format($this->currentPriceCents() / 100);
    }

    public function isMembership(): bool
    {
        return in_array($this->slug, self::MEMBERSHIPS, true);
    }

    /** The pay-any-amount form for moon lots, jewelry, specimens and other products. */
    public function isMisc(): bool
    {
        return $this->slug === 'misc';
    }

    /** The buyer types the amount: a misc purchase or an open contribution. */
    public function isOpenAmount(): bool
    {
        return in_array($this->slug, ['misc', 'open-contribution'], true);
    }

    public function minAmount(): int
    {
        return (int) ($this->isMisc() ? config('lunar.misc_min') : config('lunar.open_min'));
    }

    /**
     * On sale right now. The December holiday membership ends with the offer.
     */
    public function isAvailable(): bool
    {
        if (! $this->active) {
            return false;
        }

        return match ($this->slug) {
            'holiday-member' => self::holidayOfferOpen(),
            'holiday-renewal' => self::renewalWindowOpen(),
            'new-year-combo' => self::comboOfferOpen(),
            default => true,
        };
    }

    public static function renewalWindowOpen(): bool
    {
        $today = now('America/New_York')->toDateString();

        return $today >= config('lunar.holiday_offer.renew_from') && $today <= config('lunar.holiday_offer.renew_until');
    }

    /** The New Year Combo runs from the day after the December offer through the day its membership ends. */
    public static function comboOfferOpen(): bool
    {
        $today = now('America/New_York')->toDateString();

        return $today > config('lunar.holiday_offer.until') && $today <= config('lunar.new_year_combo.until');
    }

    public static function holidayOfferOpen(): bool
    {
        return now('America/New_York')->toDateString() <= config('lunar.holiday_offer.until');
    }

    /**
     * Price line with the fee: "$49 + $15", or "$99 via Barter Sales + $15 by card".
     */
    public function priceWithFeeLabel(): string
    {
        $fee = Registry::feeFor($this);
        $fee = $fee > 0 ? ' + '.Registry::processingFeeLabel() : '';

        return $this->barter
            ? $this->priceLabel().' via Barter Sales'.$fee.' by card'
            : $this->priceLabel().$fee;
    }

    /**
     * Button text: "Become a Founding Donor", "Join Now" for a membership, or "Order now" for an item that ships.
     */
    public function ctaLabel(): string
    {
        return match (true) {
            $this->slug === 'member', $this->slug === 'holiday-member' => 'Join Now',
            $this->slug === 'holiday-renewal' => 'Renew Now',
            $this->slug === 'luna-bucks' => 'Get Your Luna Bucks',
            $this->slug === 'moon-acreage' => 'Get Your Moon Lots',
            $this->slug === 'open-contribution' => 'Contribute',
            $this->ships => 'Order now',
            default => 'Become a '.$this->name,
        };
    }

    /**
     * The e-certificate emailed with this offering, if any.
     *
     * @return array{title: string, file: string}|null
     */
    public function certificate(): ?array
    {
        return match ($this->slug) {
            'supporter' => ['title' => 'Founding Contributor', 'file' => 'Founding-Contributor'],
            'member', 'holiday-member', 'holiday-renewal', 'new-year-combo', 'special-lunar-package', 'luna-bucks', 'moon-acreage' => ['title' => 'New Member', 'file' => 'New-Member'],
            default => null,
        };
    }

    /**
     * When the Founding Donor list goes up, and the day before it ("published after December 31st").
     *
     * @return array{from: Carbon, after: string}
     */
    public static function donorListDates(): array
    {
        $from = Carbon::parse(config('lunar.donor_list_from'), 'America/New_York')->startOfDay();

        return ['from' => $from, 'after' => $from->copy()->subDay()->format('F jS')];
    }

    /**
     * Title of the public list this product puts the buyer on, if any.
     */
    public function listTitle(): ?string
    {
        return $this->listing ? self::LISTS[$this->listing] ?? null : null;
    }
}
