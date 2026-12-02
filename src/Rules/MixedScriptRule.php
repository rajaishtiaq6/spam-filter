<?php

namespace Shaqi\SpamFilter\Rules;

use Illuminate\Http\Request;
use Shaqi\SpamFilter\Contracts\SpamRule;
use Shaqi\SpamFilter\Support\Options;
use Shaqi\SpamFilter\Support\SpamMatch;
use Shaqi\SpamFilter\Support\SubmittedFields;
use Shaqi\SpamFilter\Support\Whitelist;

class MixedScriptRule implements SpamRule
{
    public function __construct(protected Whitelist $whitelist) {}

    public function key(): string
    {
        return 'mixed_scripts';
    }

    public function match(Request $request): ?SpamMatch
    {
        if (! Options::bool('spam_filter_block_mixed_scripts', false)) {
            return null;
        }

        if ($this->whitelist->allowsIdentity($request)) {
            return null;
        }

        foreach (SubmittedFields::fromRequest($request) as $field => $value) {
            $value = $this->whitelist->maskTerms($value);

            if (preg_match('/\p{Latin}/u', $value) === 1 && preg_match('/\p{Cyrillic}/u', $value) === 1) {
                return new SpamMatch($this->key(), $field, 'cyrillic');
            }
        }

        return null;
    }
}
