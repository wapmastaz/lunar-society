<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;

/**
 * @property int $id
 * @property string $uuid
 * @property int|null $member_order_id
 * @property int|null $member_number
 * @property string $full_name
 * @property string $email
 * @property string|null $phone
 * @property string|null $address
 * @property string|null $gender
 * @property int|null $age
 * @property string|null $occupation
 * @property string $referral_code
 * @property int|null $referred_by_id
 * @property int $referral_awards
 * @property string $rules_version
 * @property Carbon $rules_accepted_at
 * @property bool $marketing_opt_in
 * @property-read Order|null $memberOrder
 * @property-read ContestPlayer|null $referrer
 */
class ContestPlayer extends Model
{
    use HasUuids;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['rules_accepted_at' => 'datetime', 'marketing_opt_in' => 'boolean'];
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
     * @return BelongsTo<Order, $this>
     */
    public function memberOrder(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'member_order_id');
    }

    /**
     * @return BelongsTo<ContestPlayer, $this>
     */
    public function referrer(): BelongsTo
    {
        return $this->belongsTo(self::class, 'referred_by_id');
    }

    /**
     * @return HasMany<ContestPlayer, $this>
     */
    public function referrals(): HasMany
    {
        return $this->hasMany(self::class, 'referred_by_id');
    }

    /**
     * @return HasMany<ContestSelection, $this>
     */
    public function selections(): HasMany
    {
        return $this->hasMany(ContestSelection::class);
    }

    /**
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Paid entry packages that were not refunded.
     *
     * @return HasMany<Order, $this>
     */
    public function paidOrders(): HasMany
    {
        return $this->orders()->where('status', OrderStatus::Paid)->whereNull('contest_refunded_at');
    }

    /** A player once they have paid for at least one package. */
    public function isActive(): bool
    {
        return $this->paidOrders()->exists();
    }

    /** Selections bought or earned, less the quadrants already picked. */
    public function credits(): int
    {
        $owned = (int) $this->paidOrders()->sum('contest_selections') + $this->referral_awards;

        return max(0, $owned - $this->selections()->where('status', ContestSelection::CONFIRMED)->count());
    }

    public function memberNumberLabel(): ?string
    {
        return $this->member_number ? Order::formatMemberNumber($this->member_number) : null;
    }

    /** The player's private page: see and pick quadrants. */
    public function dashboardUrl(): string
    {
        return URL::temporarySignedRoute('moonbase.player', now()->addDays(30), ['player' => $this->uuid]);
    }

    public function referralUrl(): string
    {
        return route('moonbase', ['ref' => $this->referral_code]);
    }
}
