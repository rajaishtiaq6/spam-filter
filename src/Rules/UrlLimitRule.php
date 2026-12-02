<?php

namespace Shaqi\SpamFilter\Rules;

use Illuminate\Http\Request;
use Shaqi\SpamFilter\Contracts\SpamRule;
use Shaqi\SpamFilter\Support\Options;
use Shaqi\SpamFilter\Support\SpamMatch;
use Shaqi\SpamFilter\Support\SubmittedFields;
use Shaqi\SpamFilter\Support\Whitelist;

class UrlLimitRule implements SpamRule
{
    public function __construct(protected Whitelist $whitelist) {}

    public function key(): string
    {
        return 'url_limit';
    }

    public function match(Request $request): ?SpamMatch
    {
        if (! Options::bool(
            'spam_filter_url_limit_enabled',
            (bool) config('plugins.spam-filter.general.url_limit.enabled', true)
        )) {
            return null;
        }

        if ($this->whitelist->allowsIdentity($request)) {
            return null;
        }

        $max = max(0, Options::int(
            'spam_filter_url_limit_max',
            (int) config('plugins.spam-filter.general.url_limit.max', 2)
        ));

        $total = 0;
        $fieldHit = null;

        foreach (SubmittedFields::fromRequest($request) as $field => $value) {
            $value = $this->whitelist->maskTerms($value);

            $count = (int) preg_match_all('~https?://|www\.|\[url|<a\s~iu', $value);

            if ($count > 0) {
                $total += $count;
                $fieldHit ??= $field;
            }
        }

        return $total > $max ? new SpamMatch($this->key(), $fieldHit, (string) $total) : null;
    }
}
