<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\GamificationEventType;
use Carbon\CarbonImmutable;
use Database\Factories\BadgeRuleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $badge_id
 * @property GamificationEventType $event_type
 * @property string $metric
 * @property int $threshold
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable([
    'badge_id',
    'event_type',
    'metric',
    'threshold',
])]
class BadgeRule extends Model
{
    /** @use HasFactory<BadgeRuleFactory> */
    use HasFactory;

    public const string METRIC_COUNT = 'count';

    public const string METRIC_STREAK = 'streak';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'badge_id' => 'integer',
            'event_type' => GamificationEventType::class,
            'threshold' => 'integer',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<Badge, $this>
     */
    public function badge(): BelongsTo
    {
        return $this->belongsTo(Badge::class);
    }

    public function isStreakRule(): bool
    {
        return $this->metric === self::METRIC_STREAK;
    }
}
