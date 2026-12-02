<?php

namespace Shaqi\SpamFilter\Rules;

use Illuminate\Http\Request;
use Shaqi\SpamFilter\Contracts\SpamRule;
use Shaqi\SpamFilter\Support\SpamMatch;
use Shaqi\SpamFilter\Support\SubmittedFields;

class CyrillicTextRule implements SpamRule
{
    public function key(): string
    {
        return 'cyrillic';
    }

    public function match(Request $request): ?SpamMatch
    {
        if (! config('plugins.spam-filter.general.block_cyrillic', true)) {
            return null;
        }

        foreach (SubmittedFields::fromRequest($request) as $field => $value) {
            if (preg_match('/\p{Cyrillic}/u', $value) === 1) {
                return new SpamMatch($this->key(), $field);
            }
        }

        return null;
    }
}
