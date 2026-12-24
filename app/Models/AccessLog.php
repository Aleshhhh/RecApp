<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AccessStatus;
use Carbon\CarbonImmutable;
use Database\Factories\AccessLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int|null $user_id
 * @property string $email
 * @property AccessStatus $status
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property string|null $failure_reason
 * @property CarbonImmutable $created_at
 */
#[Fillable([
    'user_id',
    'email',
    'status',
    'ip_address',
    'user_agent',
    'failure_reason',
    'created_at',
])]
class AccessLog extends Model
{
    /** @use HasFactory<AccessLogFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'status' => AccessStatus::class,
            'created_at' => 'immutable_datetime',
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
     * @param  Builder<AccessLog>  $query
     */
    #[Scope]
    protected function allowed(Builder $query): void
    {
        $query->where('status', AccessStatus::Allowed->value);
    }

    /**
     * @param  Builder<AccessLog>  $query
     */
    #[Scope]
    protected function denied(Builder $query): void
    {
        $query->where('status', AccessStatus::Denied->value);
    }
}
