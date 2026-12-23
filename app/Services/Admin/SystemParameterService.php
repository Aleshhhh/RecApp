<?php

declare(strict_types=1);

namespace App\Services\Admin;

use App\Contracts\SystemParameterContract;
use App\Models\SystemEventLog;
use App\Models\SystemParameter;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use UnexpectedValueException;

class SystemParameterService implements SystemParameterContract
{
    private const string CACHE_PREFIX = 'recapp:system_param:';

    private const int CACHE_TTL_SECONDS = 3600;

    public function __construct(
        private readonly CacheRepository $cache,
    ) {}

    public function get(string $key, mixed $default = null): mixed
    {
        $cacheKey = $this->cacheKey($key);
        $cached = $this->cache->get($cacheKey);

        if (is_array($cached) && array_key_exists('found', $cached)) {
            return $cached['found'] === true ? $cached['value'] : $default;
        }

        $parameter = SystemParameter::query()->where('key', $key)->first();

        if ($parameter === null) {
            $this->cache->put($cacheKey, ['found' => false, 'value' => null], self::CACHE_TTL_SECONDS);

            return $default;
        }

        $typedValue = $parameter->typedValue();
        $this->cache->put($cacheKey, ['found' => true, 'value' => $typedValue], self::CACHE_TTL_SECONDS);

        return $typedValue;
    }

    public function getInt(string $key, int $default): int
    {
        $sentinel = new \stdClass;
        $value = $this->get($key, $sentinel);

        if ($value === $sentinel) {
            return $default;
        }

        if (! is_int($value)) {
            throw new UnexpectedValueException(
                sprintf('Il parametro di sistema [%s] attende un intero, trovato [%s].', $key, get_debug_type($value))
            );
        }

        return $value;
    }

    public function getFloat(string $key, float $default): float
    {
        $sentinel = new \stdClass;
        $value = $this->get($key, $sentinel);

        if ($value === $sentinel) {
            return $default;
        }

        if (! is_float($value) && ! is_int($value)) {
            throw new UnexpectedValueException(
                sprintf('Il parametro di sistema [%s] attende un decimale, trovato [%s].', $key, get_debug_type($value))
            );
        }

        return (float) $value;
    }

    public function getBool(string $key, bool $default): bool
    {
        $sentinel = new \stdClass;
        $value = $this->get($key, $sentinel);

        if ($value === $sentinel) {
            return $default;
        }

        if (! is_bool($value)) {
            throw new UnexpectedValueException(
                sprintf('Il parametro di sistema [%s] attende un booleano, trovato [%s].', $key, get_debug_type($value))
            );
        }

        return $value;
    }

    public function getString(string $key, string $default): string
    {
        $sentinel = new \stdClass;
        $value = $this->get($key, $sentinel);

        if ($value === $sentinel) {
            return $default;
        }

        if (! is_string($value)) {
            throw new UnexpectedValueException(
                sprintf('Il parametro di sistema [%s] attende una stringa, trovato [%s].', $key, get_debug_type($value))
            );
        }

        return $value;
    }

    public function set(string $key, mixed $value, ?int $updatedByUserId = null): void
    {
        $normalizedKey = trim($key);

        if ($normalizedKey === '') {
            throw new InvalidArgumentException('La chiave del parametro di sistema non può essere vuota.');
        }

        $serialized = SystemParameter::serializeValue($value);

        DB::transaction(function () use ($normalizedKey, $serialized, $updatedByUserId): void {
            $existing = SystemParameter::query()->where('key', $normalizedKey)->first();
            $oldValue = $existing?->value;

            SystemParameter::query()->updateOrCreate(
                ['key' => $normalizedKey],
                [
                    'value' => $serialized['value'],
                    'type' => $serialized['type'],
                    'updated_by_user_id' => $updatedByUserId,
                ],
            );

            SystemEventLog::query()->create([
                'actor_user_id' => $updatedByUserId,
                'event_type' => 'system_parameter.updated',
                'level' => 'info',
                'description' => sprintf('Aggiornato parametro di sistema [%s].', $normalizedKey),
                'context' => [
                    'key' => $normalizedKey,
                    'type' => $serialized['type'],
                    'old_value' => $oldValue,
                    'new_value' => $serialized['value'],
                ],
            ]);
        });

        $this->cache->put(
            $this->cacheKey($normalizedKey),
            ['found' => true, 'value' => $value],
            self::CACHE_TTL_SECONDS,
        );
    }

    public function forget(string $key): void
    {
        $this->cache->forget($this->cacheKey($key));
    }

    public function cacheKey(string $key): string
    {
        return self::CACHE_PREFIX.$key;
    }
}
