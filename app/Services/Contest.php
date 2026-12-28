<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Exceptions\ContestException;
use App\Mail\ContestReferralAward;
use App\Models\ContestPlayer;
use App\Models\ContestSelection;
use App\Models\Order;
use App\Models\Product;
use Carbon\CarbonInterface;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * The Virtual Moon Base Contest: entries, zone picks, referrals and refunds.
 */
class Contest
{
    public const PRODUCT = 'moonbase-contest';

    /** Registration, buying and picking are allowed. */
    public static function isOpen(): bool
    {
        return (bool) config('contest.open') && now()->lt(self::closesAt());
    }

    public static function closesAt(): Carbon
    {
        return Carbon::parse((string) config('contest.closes_at'), 'America/New_York');
    }

    public static function totalQuadrants(): int
    {
        return (int) config('contest.grid.columns') * (int) config('contest.grid.rows');
    }

    /** Zones 1 to this number can be picked; the rest of the map opens later. */
    public static function openQuadrants(): int
    {
        $sections = max(1, (int) config('contest.sections'));
        $open = min($sections, max(1, (int) config('contest.open_sections')));

        return intdiv(self::totalQuadrants(), $sections) * $open;
    }

    public static function isValidQuadrant(int $quadrant): bool
    {
        return $quadrant >= 1 && $quadrant <= self::openQuadrants();
    }

    /** @return array<int, int> selections => cents */
    public static function packages(): array
    {
        return array_map('intval', (array) config('contest.packages'));
    }

    public static function packagePrice(int $selections): ?int
    {
        return self::packages()[$selections] ?? null;
    }

    /** What a package saves against buying single selections. */
    public static function packageSavings(int $selections): int
    {
        return max(0, $selections * (self::packages()[1] ?? 0) - (self::packagePrice($selections) ?? 0));
    }

    /** Cash prize in cents for this many registered players: 0 below the minimum, capped at the last step. */
    public static function cashPrizeCents(int $players): int
    {
        $prize = 0;

        foreach ((array) config('contest.prize_steps') as $need => $cents) {
            if ($players >= (int) $need) {
                $prize = (int) $cents;
            }
        }

        return $prize;
    }

    /** Extra charge for picking your own zones; without it we assign them at random. */
    public static function choiceFeeCents(): int
    {
        return (int) config('contest.choice_fee_cents');
    }

    public static function acresPerQuadrant(): int
    {
        return (int) round((int) config('contest.acres') / max(1, self::totalQuadrants()));
    }

    public static function product(): Product
    {
        return Product::firstOrCreate(['slug' => self::PRODUCT], [
            'name' => 'Moon Base Contest',
            'price_cents' => self::packages()[1] ?? 2500,
            'active' => false,
            'sort' => 0,
        ]);
    }

    /**
     * The membership a non-member buys with their entry: the December special while it runs, then the New Year Combo membership (through June 30, 2027), then the Annual Membership.
     */
    public static function joinMembership(): ?Product
    {
        $slug = match (true) {
            Product::holidayOfferOpen() => 'holiday-member',
            Product::comboOfferOpen() => 'new-year-combo',
            default => 'member',
        };
        $product = Product::firstWhere('slug', $slug);

        return $product?->isAvailable() ? $product : null;
    }

    /**
     * December Holiday members must take the January renewal to play once the December offer has ended.
     */
    public function ensureMembershipCurrent(Order $member): void
    {
        if ($member->isHolidayMember() && $member->canRenew() && ! Product::holidayOfferOpen()) {
            $price = (int) config('lunar.holiday_offer.renewal_price');

            throw new ContestException('Your December Holiday Membership needs its $'.$price.' renewal for 2027 to play. Use the renewal link emailed to you, or ask us for a new one.');
        }
    }

    /**
     * The paid member order behind a membership number, if the email matches it.
     */
    public function findMember(string $number, string $email): ?Order
    {
        $n = Order::parseMemberNumber($number);

        if (! $n) {
            return null;
        }

        return Order::query()->paid()
            ->where('member_number', $n)
            ->whereRaw('lower(email) = ?', [mb_strtolower(trim($email))])
            ->oldest('paid_at')
            ->first();
    }

    /**
     * Register (or update) a player and start their first package, holding their first zone during checkout.
     *
     * @param  array{member_order?: Order|null, join?: bool, full_name: string, email: string, phone?: string|null, address?: string|null, gender?: string|null, age?: int|null, occupation?: string|null, zone?: int|null, choose?: bool, package: int, marketing_opt_in?: bool, referral_code?: string|null, ip_address?: string|null}  $data
     */
    public function register(array $data): Order
    {
        $this->ensureOpen();

        $member = $data['member_order'] ?? null;
        $membership = ($data['join'] ?? false) ? self::joinMembership() : null;

        if (! $member && ! $membership) {
            throw new ContestException('Please enter a valid membership number, or join The Lunar Society with your entry.');
        }

        if ($member) {
            $this->ensureMembershipCurrent($member);
        }

        $price = self::packagePrice($data['package']) ?? throw new ContestException('Please choose a package.');
        $choose = (bool) ($data['choose'] ?? false);
        $choiceCents = $choose ? self::choiceFeeCents() : 0;

        if ($choose) {
            $this->ensureQuadrant((int) ($data['quadrant'] ?? 0));
        }

        return DB::transaction(function () use ($data, $member, $membership, $price, $choose, $choiceCents) {
            $player = $this->upsertPlayer($data, $member);
            $membershipCents = $membership?->currentPriceCents() ?? 0;
            $holdUntil = now()->addMinutes((int) config('lunar.hold_minutes'));

            $order = Order::create([
                'product_id' => self::product()->id,
                'status' => OrderStatus::Pending,
                'amount_cents' => $price + $choiceCents + $membershipCents,
                'processing_fee_cents' => 0,
                'email' => $player->email,
                'buyer_name' => $player->full_name,
                'phone' => $player->phone,
                'marketing_opt_in' => $player->marketing_opt_in,
                'consent_text' => 'Moon Base Contest official rules '.config('contest.rules_version'),
                'consented_at' => now(),
                'hold_expires_at' => $holdUntil,
                'ip_address' => $data['ip_address'] ?? null,
                'member_number' => $member?->member_number,
                'contest_player_id' => $player->id,
                'contest_selections' => $data['package'],
                'contest_membership_product_id' => $membership?->id,
                'contest_membership_cents' => $membershipCents,
                'contest_choice_cents' => $choiceCents,
            ]);

            $this->hold($player, $order, $choose ? (int) $data['quadrant'] : $this->randomOpenZones(1)[0], $holdUntil, ! $choose);

            return $order;
        });
    }

    /**
     * Another package for an existing player; they pick the zones on their page after paying.
     */
    public function buyMore(ContestPlayer $player, int $package, ?string $ip = null, bool $choose = false): Order
    {
        $this->ensureOpen();
        $price = self::packagePrice($package) ?? throw new ContestException('Please choose a package.');

        if (! $player->isActive()) {
            throw new ContestException('Your first entry has not been paid yet.');
        }

        if ($player->memberOrder) {
            $this->ensureMembershipCurrent($player->memberOrder);
        }

        return Order::create([
            'product_id' => self::product()->id,
            'status' => OrderStatus::Pending,
            'amount_cents' => $price + ($choose ? self::choiceFeeCents() : 0),
            'contest_choice_cents' => $choose ? self::choiceFeeCents() : 0,
            'processing_fee_cents' => 0,
            'email' => $player->email,
            'buyer_name' => $player->full_name,
            'marketing_opt_in' => $player->marketing_opt_in,
            'consent_text' => 'Moon Base Contest official rules '.config('contest.rules_version'),
            'consented_at' => now(),
            'hold_expires_at' => now()->addMinutes((int) config('lunar.hold_minutes')),
            'ip_address' => $ip,
            'member_number' => $player->member_number,
            'contest_player_id' => $player->id,
            'contest_selections' => $package,
        ]);
    }

    /**
     * Payment captured: confirm the held zone and link the player to their member number.
     * Runs inside CompleteOrder's transaction. If the hold lapsed and the zone was
     * taken, the player keeps the selection as a credit to pick again.
     */
    public function confirm(Order $order): void
    {
        $player = $order->contestPlayer;

        if (! $player) {
            return;
        }

        ContestSelection::query()
            ->where('order_id', $order->id)
            ->where('status', ContestSelection::HELD)
            ->update(['status' => ContestSelection::CONFIRMED, 'hold_expires_at' => null]);

        // Players who did not pay to choose get their zones drawn at random, now that the payment is in.
        if ((int) $order->contest_choice_cents === 0) {
            $have = $player->selections()->where('order_id', $order->id)->where('status', ContestSelection::CONFIRMED)->count();
            $this->assignRandom($player, $order, (int) $order->contest_selections - $have);
        }

        if (! $player->member_number && $order->member_number) {
            $player->update(['member_number' => $order->member_number, 'member_order_id' => $order->id]);
        }
    }

    /**
     * The referrer earns one free selection for every N new paying players they brought in.
     * Returns how many selections were newly awarded.
     */
    public function awardReferrals(ContestPlayer $player): int
    {
        $referrer = $player->referrer;

        if (! $referrer) {
            return 0;
        }

        $new = DB::transaction(function () use ($referrer) {
            $referrer = ContestPlayer::query()->lockForUpdate()->findOrFail($referrer->id);
            $paying = $referrer->referrals()->whereHas('paidOrders')->count();
            $earned = intdiv($paying, max(1, (int) config('contest.referral_threshold')));
            $new = $earned - $referrer->referral_awards;

            if ($new > 0) {
                $referrer->update(['referral_awards' => $earned]);
            }

            return max(0, $new);
        });

        if ($new > 0) {
            Mail::to($referrer->email)->queue(new ContestReferralAward($referrer->fresh(), $new));
        }

        return $new;
    }

    /**
     * Spend a credit on a zone. Final: picks cannot be changed.
     */
    public function pick(ContestPlayer $player, int $quadrant): ContestSelection
    {
        $this->ensureOpen();
        $this->ensureQuadrant($quadrant);

        return DB::transaction(function () use ($player, $quadrant) {
            $player = ContestPlayer::query()->lockForUpdate()->findOrFail($player->id);

            if ($player->credits() < 1) {
                throw new ContestException('You have no selections left. Buy another package to pick more zones.');
            }

            $paidSelections = (int) $player->paidOrders()->sum('contest_selections');
            $confirmed = $player->selections()->where('status', ContestSelection::CONFIRMED)->count();

            try {
                return $player->selections()->create([
                    'quadrant' => $quadrant,
                    'source' => $confirmed >= $paidSelections ? 'referral' : 'purchase',
                    'status' => ContestSelection::CONFIRMED,
                ]);
            } catch (UniqueConstraintViolationException) {
                throw new ContestException(ContestSelection::format($quadrant).' was just taken by another player. Please choose another.');
            }
        });
    }

    /**
     * Every zone that is taken or held during someone's checkout.
     *
     * @return list<int>
     */
    public function reservedQuadrants(): array
    {
        return array_values(ContestSelection::query()->orderBy('quadrant')->pluck('quadrant')->map(fn ($q) => (int) $q)->all());
    }

    /** Free zones whose checkout hold ran out. */
    public function expireHolds(): int
    {
        return ContestSelection::query()
            ->where('status', ContestSelection::HELD)
            ->where('hold_expires_at', '<=', now())
            ->delete();
    }

    /**
     * A refunded package gives its zones back. If the player had already
     * spent more selections than they still own, their latest picks go too.
     */
    public function release(Order $order): void
    {
        $player = $order->contestPlayer;

        if (! $player) {
            return;
        }

        DB::transaction(function () use ($order, $player) {
            ContestSelection::query()->where('order_id', $order->id)->delete();

            $owned = (int) $player->paidOrders()->sum('contest_selections') + $player->referral_awards;
            $over = $player->selections()->where('status', ContestSelection::CONFIRMED)->count() - $owned;

            if ($over > 0) {
                $player->selections()->where('status', ContestSelection::CONFIRMED)->latest('id')->limit($over)->get()->each->delete();
            }
        });
    }

    /**
     * Totals for the admin page and the minimum target.
     *
     * @return array{players: int, selections: int, picked: int, cents: int, fund_cents: int, minimum: array{players: int, by: string}, prize_cents: int, reached: bool}
     */
    public function stats(): array
    {
        $paid = Order::query()->paid()->whereNotNull('contest_player_id')->whereNull('contest_refunded_at');
        $selections = (int) (clone $paid)->sum('contest_selections');
        $minimum = (array) config('contest.minimum');
        $players = (int) (clone $paid)->distinct()->count('contest_player_id');
        $cents = (int) (clone $paid)->sum(DB::raw('amount_cents - contest_membership_cents'));

        return [
            'players' => $players,
            'selections' => $selections,
            'picked' => ContestSelection::where('status', ContestSelection::CONFIRMED)->count(),
            'cents' => $cents,
            'fund_cents' => $selections * (int) config('contest.fund_per_selection_cents'),
            'minimum' => ['players' => (int) $minimum['players'], 'by' => (string) $minimum['by']],
            'prize_cents' => self::cashPrizeCents($players),
            'reached' => $players >= (int) $minimum['players'],
        ];
    }

    /**
     * Refund the contest part of every paid entry (never a membership bought with it)
     * and clear the map. Returns [refunded orders, failures].
     *
     * @return array{0: int, 1: int}
     */
    public function refundAll(Stripe $stripe): array
    {
        $done = 0;
        $failed = 0;

        Order::query()->paid()->whereNotNull('contest_player_id')->whereNull('contest_refunded_at')
            ->orderBy('id')->each(function (Order $order) use ($stripe, &$done, &$failed) {
                try {
                    if ($order->stripe_payment_intent_id && $order->contestCents() > 0) {
                        $stripe->refund($order->stripe_payment_intent_id, $order->contestCents(), ['order' => $order->uuid, 'reason' => 'moonbase-contest-minimum']);
                    }
                } catch (\Throwable $e) {
                    Log::error('Contest refund failed', ['order' => $order->uuid, 'error' => $e->getMessage()]);
                    $failed++;

                    return;
                }

                $order->update(array_filter([
                    'contest_refunded_at' => now(),
                    // A membership bought with the entry stays paid; an entry alone is fully refunded.
                    'status' => $order->contest_membership_cents > 0 ? null : OrderStatus::Refunded,
                    'refunded_at' => $order->contest_membership_cents > 0 ? null : now(),
                ]));
                ContestSelection::query()->where('contest_player_id', $order->contest_player_id)->delete();
                $done++;
            });

        return [$done, $failed];
    }

    protected function ensureOpen(): void
    {
        if (! self::isOpen()) {
            throw new ContestException('The Moon Base Contest is not open for entries right now.');
        }
    }

    protected function ensureQuadrant(int $quadrant): void
    {
        if (! self::isValidQuadrant($quadrant)) {
            throw new ContestException('Please choose a zone from 1 to '.number_format(self::openQuadrants()).'.');
        }

        if (ContestSelection::where('quadrant', $quadrant)->exists()) {
            throw new ContestException(ContestSelection::format($quadrant).' is already taken. Please choose another.');
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function upsertPlayer(array $data, ?Order $member): ContestPlayer
    {
        $email = mb_strtolower(trim((string) $data['email']));
        $details = array_filter([
            'full_name' => trim((string) $data['full_name']),
            'phone' => $data['phone'] ?? null,
            'address' => $data['address'] ?? null,
            'gender' => $data['gender'] ?? null,
            'age' => $data['age'] ?? null,
            'occupation' => $data['occupation'] ?? null,
        ], fn ($v) => $v !== null && $v !== '');

        $player = ContestPlayer::query()
            ->where('email', $email)
            ->when($member, fn ($q) => $q->where('member_number', $member->member_number))
            ->first();

        $common = [
            'rules_version' => (string) config('contest.rules_version'),
            'rules_accepted_at' => now(),
            'marketing_opt_in' => (bool) ($data['marketing_opt_in'] ?? false) || (bool) $player?->marketing_opt_in,
        ];

        if ($player) {
            $player->update($details + $common);

            return $player;
        }

        $referrer = ($code = trim((string) ($data['referral_code'] ?? ''))) !== ''
            ? ContestPlayer::firstWhere('referral_code', Str::upper($code))
            : null;

        return ContestPlayer::create($details + $common + [
            'email' => $email,
            'member_order_id' => $member?->id,
            'member_number' => $member?->member_number,
            'referral_code' => $this->newReferralCode(),
            'referred_by_id' => $referrer && $referrer->email !== $email ? $referrer->id : null,
            'ip_address' => $data['ip_address'] ?? null,
        ]);
    }

    /**
     * Random open zones, drawn with a cryptographically secure generator. Nobody on our side picks them.
     *
     * @return list<int>
     */
    protected function randomOpenZones(int $count): array
    {
        $taken = array_flip(ContestSelection::query()->pluck('quadrant')->map(fn ($q) => (int) $q)->all());
        $open = [];

        for ($zone = 1, $max = self::openQuadrants(); $zone <= $max; $zone++) {
            if (! isset($taken[$zone])) {
                $open[] = $zone;
            }
        }

        if (count($open) < $count) {
            throw new ContestException('There are no open zones left to assign right now.');
        }

        // Partial Fisher-Yates shuffle.
        for ($i = 0; $i < $count; $i++) {
            $j = random_int($i, count($open) - 1);
            [$open[$i], $open[$j]] = [$open[$j], $open[$i]];
        }

        return array_slice($open, 0, $count);
    }

    /** Assign up to $count random zones to a paid order. Zones that cannot be assigned stay as selections to pick. */
    protected function assignRandom(ContestPlayer $player, Order $order, int $count): void
    {
        while ($count > 0) {
            try {
                $zones = $this->randomOpenZones($count);
            } catch (ContestException) {
                return;
            }

            foreach ($zones as $zone) {
                try {
                    $player->selections()->create([
                        'order_id' => $order->id,
                        'quadrant' => $zone,
                        'source' => 'assigned',
                        'status' => ContestSelection::CONFIRMED,
                    ]);
                    $count--;
                } catch (UniqueConstraintViolationException) {
                    // Taken a moment ago by someone else: draw again.
                }
            }
        }
    }

    protected function hold(ContestPlayer $player, Order $order, int $quadrant, CarbonInterface $until, bool $assigned = false): void
    {
        try {
            $player->selections()->create([
                'order_id' => $order->id,
                'quadrant' => $quadrant,
                'source' => $assigned ? 'assigned' : 'purchase',
                'status' => ContestSelection::HELD,
                'hold_expires_at' => $until,
            ]);
        } catch (UniqueConstraintViolationException) {
            throw new ContestException(ContestSelection::format($quadrant).' was just taken by another player. Please choose another.');
        }
    }

    protected function newReferralCode(): string
    {
        do {
            $code = Str::upper(Str::random(8));
        } while (ContestPlayer::where('referral_code', $code)->exists());

        return $code;
    }
}
