<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\GamificationEventType;
use Carbon\CarbonImmutable;
use Database\Factories\DailyMissionTemplateFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $slug
 * @property string $title
 * @property string $description
 * @property GamificationEventType $event_type
 * @property int $target_count
 * @property int $reward_points
 * @property string $icon_key
 * @property bool $is_active
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable([
    'slug',
    'title',
    'description',
    'event_type',
    'target_count',
    'reward_points',
    'icon_key',
    'is_active',
])]
class DailyMissionTemplate extends Model
{
    /** @use HasFactory<DailyMissionTemplateFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'event_type' => GamificationEventType::class,
            'target_count' => 'integer',
            'reward_points' => 'integer',
            'is_active' => 'boolean',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return HasMany<DailyMission, $this>
     */
    public function dailyMissions(): HasMany
    {
        return $this->hasMany(DailyMission::class);
    }

    /**
     * @param  Builder<DailyMissionTemplate>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }
}
