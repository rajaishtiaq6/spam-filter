<?php

namespace Shaqi\SpamFilter\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SubmittedFields
{
    /**
     * Fields used for matching: the email field is reduced to its local part.
     *
     * @return array<string, string>
     */
    public static function fromRequest(Request $request): array
    {
        return static::collect($request, true);
    }

    /**
     * Fields used for the log details: full values, including the email domain.
     *
     * @return array<string, string>
     */
    public static function snapshot(Request $request): array
    {
        return static::collect($request, false);
    }

    /**
     * @return array<string, string>
     */
    protected static function collect(Request $request, bool $reduceEmail): array
    {
        $result = [];

        static::walk($request->all(), '', $result, $reduceEmail);

        return $result;
    }

    /**
     * @param  array<string|int, mixed>  $data
     * @param  array<string, string>  $result
     */
    protected static function walk(array $data, string $prefix, array &$result, bool $reduceEmail): void
    {
        foreach ($data as $key => $value) {
            $path = $prefix === '' ? (string) $key : $prefix.'.'.$key;

            if (is_array($value)) {
                static::walk($value, $path, $result, $reduceEmail);

                continue;
            }

            if (! is_string($value) || $value === '') {
                continue;
            }

            if (static::isIgnored($path, (string) $key)) {
                continue;
            }

            if (static::hasIgnoredPrefix($path, (string) $key, $value)) {
                continue;
            }

            $result[$path] = $reduceEmail
                ? static::prepareValue((string) $key, $value)
                : $value;
        }
    }

    protected static function isIgnored(string $path, string $leaf): bool
    {
        $fields = (array) config('plugins.spam-filter.general.ignored_fields', []);

        if (in_array($leaf, $fields, true) || in_array($path, $fields, true)) {
            return true;
        }

        $patterns = (array) config('plugins.spam-filter.general.ignored_field_patterns', []);

        if ($patterns === []) {
            return false;
        }

        return Str::is($patterns, $leaf) || Str::is($patterns, $path);
    }

    protected static function hasIgnoredPrefix(string $path, string $leaf, string $value): bool
    {
        $prefixes = (array) config('plugins.spam-filter.general.ignored_value_prefixes', []);

        $candidates = $prefixes[$leaf] ?? $prefixes[$path] ?? [];

        foreach ((array) $candidates as $prefix) {
            if ($prefix !== '' && str_starts_with($value, (string) $prefix)) {
                return true;
            }
        }

        return false;
    }

    protected static function prepareValue(string $leaf, string $value): string
    {
        $emailFields = (array) config('plugins.spam-filter.general.email_fields', ['email']);

        if (! in_array($leaf, $emailFields, true)) {
            return $value;
        }

        $at = mb_strpos($value, '@', 0, 'UTF-8');

        return $at === false ? $value : mb_substr($value, 0, $at, 'UTF-8');
    }
}
