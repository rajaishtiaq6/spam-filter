<?php

namespace Shaqi\SpamFilter\Rules;

use Illuminate\Http\Request;
use Shaqi\SpamFilter\Contracts\SpamRule;
use Shaqi\SpamFilter\Support\Options;
use Shaqi\SpamFilter\Support\SpamMatch;
use Shaqi\SpamFilter\Support\Whitelist;

class CloudflareRule implements SpamRule
{
    public function __construct(protected Whitelist $whitelist) {}

    public function key(): string
    {
        return 'cloudflare';
    }

    public function match(Request $request): ?SpamMatch
    {
        if (! Options::bool(
            'spam_filter_cloudflare_enabled',
            (bool) config('plugins.spam-filter.general.cloudflare.enabled', false)
        )) {
            return null;
        }

        if ($this->whitelist->allowsIdentity($request)) {
            return null;
        }

        $country = strtoupper(trim((string) $request->header('CF-IPCountry', '')));

        $blockedCountries = array_map(
            'strtoupper',
            Options::lines(
                'spam_filter_cloudflare_blocked_countries',
                (array) config('plugins.spam-filter.general.cloudflare.blocked_countries', [])
            )
        );

        if ($country !== '' && in_array($country, $blockedCountries, true)) {
            return new SpamMatch($this->key(), 'country', $country);
        }

        if (Options::bool(
            'spam_filter_cloudflare_block_tor',
            (bool) config('plugins.spam-filter.general.cloudflare.block_tor', false)
        ) && $country === 'T1') {
            return new SpamMatch($this->key(), 'country', 'T1');
        }

        if (Options::bool(
            'spam_filter_cloudflare_block_unknown_country',
            (bool) config('plugins.spam-filter.general.cloudflare.block_unknown_country', false)
        ) && $country === 'XX') {
            return new SpamMatch($this->key(), 'country', 'XX');
        }

        $threatThreshold = Options::int(
            'spam_filter_cloudflare_threat_score',
            (int) config('plugins.spam-filter.general.cloudflare.threat_score', 0)
        );

        $threatScore = (int) $request->header('CF-Threat-Score', -1);

        if ($threatThreshold > 0 && $threatScore >= $threatThreshold) {
            return new SpamMatch($this->key(), 'threat_score', (string) $threatScore);
        }

        $botThreshold = Options::int(
            'spam_filter_cloudflare_bot_score',
            (int) config('plugins.spam-filter.general.cloudflare.bot_score', 0)
        );

        $botScore = (int) $request->header('CF-Bot-Score', -1);

        if ($botThreshold > 0 && $botScore >= $botThreshold) {
            return new SpamMatch($this->key(), 'bot_score', (string) $botScore);
        }

        return null;
    }
}
