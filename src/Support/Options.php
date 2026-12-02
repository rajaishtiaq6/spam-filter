<?php

namespace Shaqi\SpamFilter\Support;

class Options
{
    public static function bool(string $key, bool $default = false): bool
    {
        return filter_var(setting($key, $default), FILTER_VALIDATE_BOOLEAN);
    }

    public static function int(string $key, int $default = 0): int
    {
        $value = setting($key);

        if ($value === null || $value === '') {
            return $default;
        }

        return (int) $value;
    }

    /**
     * @param  array<int, string>  $default
     * @return array<int, string>
     */
    public static function lines(string $key, array $default = []): array
    {
        $value = setting($key);

        if ($value === null || $value === '') {
            return static::normalizeLines($default);
        }

        return static::normalizeLines(preg_split('/\R/u', (string) $value) ?: []);
    }

    /**
     * @param  array<int, mixed>  $lines
     * @return array<int, string>
     */
    public static function normalizeLines(array $lines): array
    {
        $result = [];

        foreach ($lines as $line) {
            $line = trim((string) $line);

            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }

            $result[] = $line;
        }

        return array_values(array_unique($result));
    }
}
