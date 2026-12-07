<?php

namespace Shaqi\SpamFilter\Support;

use Botble\Setting\Facades\Setting;

class WordListSync
{
    /**
     * Merge (or replace) the terms from spam-words.txt into the saved setting.
     * Returns the resulting term count; 0 means no source terms were found.
     */
    public static function sync(bool $replace = false): int
    {
        $terms = SpamWordList::fromFile();

        if ($terms === []) {
            $terms = (array) config('plugins.spam-filter.general.fallback_words', []);
        }

        if ($terms === []) {
            return 0;
        }

        $minLength = (int) config(
            'plugins.spam-filter.general.min_term_length',
            SpamWordList::MIN_TERM_LENGTH
        );

        $current = setting('spam_filter_blocked_words');
        $currentTerms = is_string($current) && trim($current) !== ''
            ? SpamWordList::normalize(preg_split('/\R/u', $current) ?: [], $minLength)
            : [];

        $merged = $replace
            ? SpamWordList::normalize($terms, $minLength)
            : SpamWordList::normalize([...$currentTerms, ...$terms], $minLength);

        if ($replace || count($merged) > count($currentTerms)) {
            Setting::set('spam_filter_blocked_words', SpamWordList::toText($merged))->save();
        }

        return count($merged);
    }

    public static function sourceFound(): bool
    {
        return SpamWordList::fromFile() !== [];
    }
}
