<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\SystemParameterFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use InvalidArgumentException;

/**
 * @property int $id
 * @property string $key
 * @property string $value
 * @property string $type
 * @property string|null $description
 * @property int|null $updated_by_user_id
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable([
    'key',
    'value',
    'type',
    'description',
    'updated_by_user_id',
])]
class SystemParameter extends Model
{
    /** @use HasFactory<SystemParameterFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'updated_by_user_id' => 'integer',
            'created_at' => 'immutable_datetime',
            'updated_at' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by_user_id');
    }

    public function typedValue(): mixed
    {
        return match ($this->type) {
            'int' => $this->castInt($this->value),
            'float' => $this->castFloat($this->value),
            'bool' => $this->castBool($this->value),
            'string' => $this->value,
            'json' => json_decode($this->value, true, 512, JSON_THROW_ON_ERROR),
            default => throw new InvalidArgumentException(
                sprintf('Tipo parametro di sistema non supportato [%s] per la chiave [%s].', $this->type, $this->key)
            ),
        };
    }

    /**
     * @return array{value: string, type: string}
     */
    public static function serializeValue(mixed $value): array
    {
        if (is_bool($value)) {
            return ['value' => $value ? 'true' : 'false', 'type' => 'bool'];
        }

        if (is_int($value)) {
            return ['value' => (string) $value, 'type' => 'int'];
        }

        if (is_float($value)) {
            return ['value' => (string) $value, 'type' => 'float'];
        }

        if (is_string($value)) {
            return ['value' => $value, 'type' => 'string'];
        }

        if (is_array($value)) {
            return [
                'value' => json_encode($value, JSON_THROW_ON_ERROR),
                'type' => 'json',
            ];
        }

        throw new InvalidArgumentException(
            sprintf('Valore non serializzabile di tipo [%s] per parametro di sistema.', get_debug_type($value))
        );
    }

    private function castInt(string $raw): int
    {
        if (filter_var($raw, FILTER_VALIDATE_INT) === false) {
            throw new InvalidArgumentException(
                sprintf('Valore intero non valido [%s] per il parametro [%s].', $raw, $this->key)
            );
        }

        return (int) $raw;
    }

    private function castFloat(string $raw): float
    {
        if (! is_numeric($raw)) {
            throw new InvalidArgumentException(
                sprintf('Valore decimale non valido [%s] per il parametro [%s].', $raw, $this->key)
            );
        }

        return (float) $raw;
    }

    private function castBool(string $raw): bool
    {
        $parsed = filter_var($raw, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);

        if ($parsed === null) {
            throw new InvalidArgumentException(
                sprintf('Valore booleano non valido [%s] per il parametro [%s].', $raw, $this->key)
            );
        }

        return $parsed;
    }
}
