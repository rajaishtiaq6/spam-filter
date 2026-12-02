<?php

namespace Shaqi\SpamFilter\Support;

class SpamWordList
{
    public const MIN_TERM_LENGTH = 3;

    /**
     * The root file is the editable source; the bundled copy keeps the plugin
     * self-contained if the root file is missing (for example after a deploy).
     *
     * @return array<int, string>
     */
    public static function paths(): array
    {
        return [
            base_path('spam-words.txt'),
            platform_path('plugins/spam-filter/resources/data/spam-words.txt'),
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function fromFile(?string $path = null): array
    {
        if ($path === null) {
            foreach (static::paths() as $candidate) {
                if (is_readable($candidate)) {
                    $path = $candidate;

                    break;
                }
            }
        }

        if (! $path || ! is_readable($path)) {
            return [];
        }

        return static::parse((string) file_get_contents($path));
    }

    /**
     * Accepts plain text (one term per line, # comments) and the legacy
     * PHP-array format that was originally placed in spam-words.txt.
     *
     * @return array<int, string>
     */
    public static function parse(string $contents): array
    {
        $contents = preg_replace('/^\xEF\xBB\xBF/', '', $contents) ?? $contents;
        $terms = [];

        if (preg_match('/^\s*(array\s*\(|\[)/i', $contents)) {
            if (preg_match_all("/'((?:[^'\\\\]|\\\\.)*)'/", $contents, $matches)) {
                $terms = array_map(
                    fn (string $term): string => stripcslashes($term),
                    $matches[1]
                );
            }
        }

        if ($terms === []) {
            foreach (preg_split('/\R/u', $contents) ?: [] as $line) {
                $line = trim($line);

                if ($line === '' || str_starts_with($line, '#')) {
                    continue;
                }

                $terms[] = $line;
            }
        }

        return static::normalize($terms);
    }

    /**
     * @param  array<int, mixed>  $terms
     * @return array<int, string>
     */
    public static function normalize(array $terms, int $minLength = self::MIN_TERM_LENGTH): array
    {
        $unique = [];

        foreach ($terms as $term) {
            $term = trim((string) $term);

            if ($term === '' || str_starts_with($term, '#')) {
                continue;
            }

            $term = preg_replace('/\s+/u', ' ', $term) ?? $term;

            if (mb_strlen($term, 'UTF-8') < $minLength) {
                continue;
            }

            $folded = mb_convert_case($term, MB_CASE_FOLD, 'UTF-8');

            if (! isset($unique[$folded])) {
                $unique[$folded] = $term;
            }
        }

        $values = array_values($unique);

        usort(
            $values,
            fn (string $a, string $b): int => mb_strlen($b, 'UTF-8') <=> mb_strlen($a, 'UTF-8')
        );

        return $values;
    }

    /**
     * @param  array<int, string>  $terms
     */
    public static function toText(array $terms): string
    {
        return implode(PHP_EOL, $terms);
    }
}
