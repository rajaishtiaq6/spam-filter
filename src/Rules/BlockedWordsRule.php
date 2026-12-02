<?php

namespace Shaqi\SpamFilter\Rules;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Shaqi\SpamFilter\Contracts\SpamRule;
use Shaqi\SpamFilter\Support\HomoglyphNormalizer;
use Shaqi\SpamFilter\Support\Options;
use Shaqi\SpamFilter\Support\SpamMatch;
use Shaqi\SpamFilter\Support\SpamWordList;
use Shaqi\SpamFilter\Support\SubmittedFields;
use Shaqi\SpamFilter\Support\Whitelist;

class BlockedWordsRule implements SpamRule
{
    public function __construct(protected Whitelist $whitelist) {}

    public function key(): string
    {
        return 'blocked_words';
    }

    public function match(Request $request): ?SpamMatch
    {
        if (! Options::bool('spam_filter_blocked_words_enabled', true)) {
            return null;
        }

        if ($this->whitelist->allowsIdentity($request)) {
            return null;
        }

        $terms = $this->terms();

        if ($terms === []) {
            return null;
        }

        $maxLength = (int) config('plugins.spam-filter.general.max_field_scan_length', 100000);

        foreach (SubmittedFields::fromRequest($request) as $field => $value) {
            $haystack = $this->normalize($this->whitelist->maskTerms($value));

            if ($haystack === '') {
                continue;
            }

            if (mb_strlen($haystack, 'UTF-8') > $maxLength) {
                $haystack = mb_substr($haystack, 0, $maxLength, 'UTF-8');
            }

            foreach ($terms as $term) {
                $needle = mb_convert_case($term, MB_CASE_FOLD, 'UTF-8');

                $matched = $this->isWholeWordTerm($term)
                    ? $this->matchesWholeWord($haystack, $needle)
                    : mb_strpos($haystack, $needle, 0, 'UTF-8') !== false;

                if ($matched) {
                    return new SpamMatch($this->key(), $field, $term);
                }
            }
        }

        return null;
    }

    /**
     * @return array<int, string>
     */
    protected function terms(): array
    {
        $setting = setting('spam_filter_blocked_words');

        if ($setting === null) {
            $terms = SpamWordList::fromFile();

            if ($terms === []) {
                $terms = (array) config('plugins.spam-filter.general.fallback_words', []);
            }

            $raw = implode(PHP_EOL, $terms);
        } else {
            $raw = (string) $setting;
        }

        if ($raw === '') {
            return [];
        }

        $minLength = (int) config('plugins.spam-filter.general.min_term_length', SpamWordList::MIN_TERM_LENGTH);
        $cacheKey = 'spam-filter:words:'.sha1($raw.'|'.$minLength);

        return Cache::remember($cacheKey, now()->addHour(), function () use ($raw, $minLength): array {
            return SpamWordList::normalize(preg_split('/\R/u', $raw) ?: [], $minLength);
        });
    }

    protected function normalize(string $value): string
    {
        // Fold Cyrillic/Greek lookalikes to Latin before matching, so a word
        // written with "viаgra" (Cyrillic а) still matches "viagra".
        $value = HomoglyphNormalizer::normalize($value);
        $value = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $value = preg_replace('/\s+/u', ' ', $value) ?? $value;

        return mb_convert_case(trim($value), MB_CASE_FOLD, 'UTF-8');
    }

    protected function isWholeWordTerm(string $term): bool
    {
        return preg_match('/^[\p{L}\p{N}-]+$/u', $term) === 1;
    }

    protected function matchesWholeWord(string $haystack, string $needle): bool
    {
        if ($needle === '') {
            return false;
        }

        $pattern = '/(?<![\p{L}\p{N}])'.preg_quote($needle, '/').'(?![\p{L}\p{N}])/u';

        return preg_match($pattern, $haystack) === 1;
    }
}
