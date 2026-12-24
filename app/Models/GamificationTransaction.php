<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\GamificationEventType;
use Carbon\CarbonImmutable;
use Database\Factories\GamificationTransactionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $user_id
 * @property GamificationEventType $event_type
 * @property string $deduplication_key
 * @property int $points_awarded
 * @property CarbonImmutable $awarded_on
 * @property array<string, mixed>|null $metadata
 * @property CarbonImmutable $occurred_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable([
    'user_id',
    'event_type',
    'deduplication_key',
    'points_awarded',
    'awarded_on',
    'metadata',
    'occurred_at',
])]
class GamificationTransaction extends Model
{
    /** @use HasFactory<GamificationTransactionFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'event_type' => GamificationEventType::class,
            'points_awarded' => 'integer',
            'awarded_on' => 'immutable_date',
            'metadata' => 'array',
            'occurred_at' => 'immutable_datetime',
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
}
