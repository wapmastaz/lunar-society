<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $contest_player_id
 * @property int|null $order_id
 * @property int $quadrant
 * @property string $source
 * @property string $status
 * @property Carbon|null $hold_expires_at
 * @property Carbon $created_at
 * @property-read ContestPlayer $player
 */
class ContestSelection extends Model
{
    public const HELD = 'held';

    public const CONFIRMED = 'confirmed';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['hold_expires_at' => 'datetime'];
    }

    /**
     * @return BelongsTo<ContestPlayer, $this>
     */
    public function player(): BelongsTo
    {
        return $this->belongsTo(ContestPlayer::class, 'contest_player_id');
    }

    public function label(): string
    {
        return self::format($this->quadrant);
    }

    /** 42 -> "Q-00042". */
    public static function format(int $quadrant): string
    {
        return sprintf('Q-%05d', $quadrant);
    }
}
