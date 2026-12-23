<?php

declare(strict_types=1);

namespace App\Contracts;

interface SystemParameterContract
{
    public function get(string $key, mixed $default = null): mixed;

    public function getInt(string $key, int $default): int;

    public function getFloat(string $key, float $default): float;

    public function getBool(string $key, bool $default): bool;

    public function getString(string $key, string $default): string;

    public function set(string $key, mixed $value, ?int $updatedByUserId = null): void;

    public function forget(string $key): void;
}
