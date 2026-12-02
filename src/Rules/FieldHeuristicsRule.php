<?php

namespace Shaqi\SpamFilter\Rules;

use Illuminate\Http\Request;
use Shaqi\SpamFilter\Contracts\SpamRule;
use Shaqi\SpamFilter\Support\Options;
use Shaqi\SpamFilter\Support\SpamMatch;
use Shaqi\SpamFilter\Support\SubmittedFields;
use Shaqi\SpamFilter\Support\Whitelist;

class FieldHeuristicsRule implements SpamRule
{
    public function __construct(protected Whitelist $whitelist) {}

    public function key(): string
    {
        return 'heuristics';
    }

    public function match(Request $request): ?SpamMatch
    {
        if (! Options::bool(
            'spam_filter_heuristics_enabled',
            (bool) config('plugins.spam-filter.general.heuristics.enabled', true)
        )) {
            return null;
        }

        if ($this->whitelist->allowsIdentity($request)) {
            return null;
        }

        $maxCaps = max(0, min(100, Options::int(
            'spam_filter_max_caps_ratio',
            (int) config('plugins.spam-filter.general.heuristics.max_caps_ratio', 80)
        )));

        $maxRepeat = max(2, Options::int(
            'spam_filter_max_repeated_chars',
            (int) config('plugins.spam-filter.general.heuristics.max_repeated_chars', 5)
        ));

        $maxDigits = max(0, min(100, Options::int(
            'spam_filter_max_digits_ratio',
            (int) config('plugins.spam-filter.general.heuristics.max_digits_ratio', 50)
        )));

        $blockUrlInName = Options::bool(
            'spam_filter_block_url_in_name',
            (bool) config('plugins.spam-filter.general.heuristics.block_url_in_name', true)
        );

        foreach (SubmittedFields::fromRequest($request) as $field => $value) {
            $value = trim($this->whitelist->maskTerms($value));

            if ($value === '') {
                continue;
            }

            if ($field === 'name' && $blockUrlInName && preg_match('~https?://|www\.|@~iu', $value) === 1) {
                return new SpamMatch($this->key(), $field, 'url_in_name');
            }

            $length = mb_strlen($value, 'UTF-8');

            if ($length < 20) {
                continue;
            }

            $letters = (int) preg_match_all('/\p{L}/u', $value);
            $uppercase = (int) preg_match_all('/\p{Lu}/u', $value);

            if ($letters >= 20 && $length >= 40 && ($uppercase / $letters) * 100 > $maxCaps) {
                return new SpamMatch($this->key(), $field, 'caps');
            }

            $repeat = max(1, $maxRepeat - 1);

            if (preg_match('/(\S)\1{'.$repeat.',}/u', $value) === 1) {
                return new SpamMatch($this->key(), $field, 'repeated');
            }

            $digits = (int) preg_match_all('/\d/', $value);

            if ($length >= 30 && ($digits / $length) * 100 > $maxDigits) {
                return new SpamMatch($this->key(), $field, 'digits');
            }
        }

        return null;
    }
}
