<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\SystemEventLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int|null $actor_user_id
 * @property string $event_type
 * @property string $level
 * @property string $description
 * @property array<string, mixed>|null $context
 * @property string|null $ip_address
 * @property CarbonImmutable $created_at
 */
#[Fillable([
    'actor_user_id',
    'event_type',
    'level',
    'description',
    'context',
    'ip_address',
    'created_at',
])]
class SystemEventLog extends Model
{
    /** @use HasFactory<SystemEventLogFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'actor_user_id' => 'integer',
            'context' => 'array',
            'created_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }

    /**
     * @param  Builder<SystemEventLog>  $query
     */
    #[Scope]
    protected function ofType(Builder $query, string $eventType): void
    {
        $query->where('event_type', $eventType);
    }

    /**
     * @param  Builder<SystemEventLog>  $query
     */
    #[Scope]
    protected function level(Builder $query, string $level): void
    {
        $query->where('level', $level);
    }
}
