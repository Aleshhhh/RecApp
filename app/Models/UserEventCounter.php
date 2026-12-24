<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\GamificationEventType;
use Carbon\CarbonImmutable;
use Database\Factories\UserEventCounterFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $user_id
 * @property GamificationEventType $event_type
 * @property int $count
 * @property CarbonImmutable|null $last_event_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable([
    'user_id',
    'event_type',
    'count',
    'last_event_at',
])]
class UserEventCounter extends Model
{
    /** @use HasFactory<UserEventCounterFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'event_type' => GamificationEventType::class,
            'count' => 'integer',
            'last_event_at' => 'immutable_datetime',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return array<string, int>
     */
    public static function countsForUser(int $userId): array
    {
        /** @var array<string, int> */
        return self::query()
            ->where('user_id', $userId)
            ->pluck('count', 'event_type')
            ->map(static fn (mixed $count): int => (int) $count)
            ->all();
    }
}
