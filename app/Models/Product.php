<?php

namespace App\Models;

use App\Services\Registry;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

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
        'supporters' => 'Supporters list',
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

    public function priceLabel(): string
    {
        return '$'.number_format($this->price_cents / 100);
    }

    /**
     * Price line with the fee: "$49 + $15", or "$99 via Barter Sales + $15 by PayPal".
     */
    public function priceWithFeeLabel(): string
    {
        $fee = Registry::feeFor($this);
        $fee = $fee > 0 ? ' + '.Registry::processingFeeLabel() : '';

        return $this->barter
            ? $this->priceLabel().' via Barter Sales'.$fee.' by PayPal'
            : $this->priceLabel().$fee;
    }

    /**
     * Button text: "Become a Founding Donor", "Become a Member", or "Order now" for an item that ships.
     */
    public function ctaLabel(): string
    {
        return $this->ships ? 'Order now' : 'Become a '.Str::after($this->name, 'New ');
    }

    /**
     * The e-certificate emailed with this offering, if any.
     *
     * @return array{title: string, file: string}|null
     */
    public function certificate(): ?array
    {
        return match ($this->slug) {
            'supporter' => ['title' => 'Founding Supporter', 'file' => 'Founding-Supporter'],
            'member' => ['title' => 'New Member', 'file' => 'New-Member'],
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
