<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\DailyMissionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $user_id
 * @property int $daily_mission_template_id
 * @property CarbonImmutable $mission_date
 * @property int $progress_count
 * @property int $target_count
 * @property int $points_awarded
 * @property CarbonImmutable|null $completed_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable([
    'user_id',
    'daily_mission_template_id',
    'mission_date',
    'progress_count',
    'target_count',
    'points_awarded',
    'completed_at',
])]
class DailyMission extends Model
{
    /** @use HasFactory<DailyMissionFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'daily_mission_template_id' => 'integer',
            'mission_date' => 'immutable_date',
            'progress_count' => 'integer',
            'target_count' => 'integer',
            'points_awarded' => 'integer',
            'completed_at' => 'immutable_datetime',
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
     * @return BelongsTo<DailyMissionTemplate, $this>
     */
    public function template(): BelongsTo
    {
        return $this->belongsTo(DailyMissionTemplate::class, 'daily_mission_template_id');
    }

    public function isCompleted(): bool
    {
        return $this->completed_at !== null;
    }

    public function progressPercent(): int
    {
        if ($this->target_count <= 0) {
            return 0;
        }

        return (int) min(100, round(($this->progress_count / $this->target_count) * 100));
    }
}
