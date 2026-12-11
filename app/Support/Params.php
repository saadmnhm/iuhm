<?php

namespace App\Support;

use App\Services\ParameterService;

/** Short static accessor: Params::int('general.pagination.default', 15) */
class Params
{
    public static function service(): ParameterService
    {
        return app(ParameterService::class);
    }

    public static function get(string $key, mixed $fallback = null): mixed
    {
        return static::service()->get($key, $fallback);
    }

    public static function int(string $key, int $fallback = 0): int
    {
        return static::service()->int($key, $fallback);
    }

    public static function bool(string $key, bool $fallback = false): bool
    {
        return static::service()->bool($key, $fallback);
    }

    public static function string(string $key, string $fallback = ''): string
    {
        return static::service()->string($key, $fallback);
    }

    public static function perPage(string $bucket, int $fallback): int
    {
        return static::service()->perPage($bucket, $fallback);
    }
}
