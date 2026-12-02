<?php

namespace Shaqi\SpamFilter\Rules;

use Illuminate\Http\Request;
use Shaqi\SpamFilter\Contracts\SpamRule;
use Shaqi\SpamFilter\Support\HomoglyphNormalizer;
use Shaqi\SpamFilter\Support\Options;
use Shaqi\SpamFilter\Support\SpamMatch;
use Shaqi\SpamFilter\Support\SubmittedFields;
use Shaqi\SpamFilter\Support\Whitelist;

class RegexRule implements SpamRule
{
    public function __construct(protected Whitelist $whitelist) {}

    public function key(): string
    {
        return 'regex';
    }

    public function match(Request $request): ?SpamMatch
    {
        if (! Options::bool('spam_filter_regex_enabled', true)) {
            return null;
        }

        if ($this->whitelist->allowsIdentity($request)) {
            return null;
        }

        $patterns = array_slice(
            Options::lines(
                'spam_filter_regex_rules',
                (array) config('plugins.spam-filter.general.regex_rules', [])
            ),
            0,
            100
        );

        if ($patterns === []) {
            return null;
        }

        $fields = SubmittedFields::fromRequest($request);

        foreach ($patterns as $pattern) {
            if ($pattern === '' || $pattern[0] !== '/') {
                continue;
            }

            foreach ($fields as $field => $value) {
                $result = @preg_match($pattern, HomoglyphNormalizer::normalize($this->whitelist->maskTerms($value)));

                if ($result === 1) {
                    return new SpamMatch($this->key(), $field, $pattern);
                }
            }
        }

        return null;
    }
}
