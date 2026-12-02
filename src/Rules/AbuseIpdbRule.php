<?php

namespace Shaqi\SpamFilter\Rules;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Shaqi\SpamFilter\Contracts\SpamRule;
use Shaqi\SpamFilter\Support\ClientIp;
use Shaqi\SpamFilter\Support\Options;
use Shaqi\SpamFilter\Support\PublicIp;
use Shaqi\SpamFilter\Support\SpamMatch;
use Shaqi\SpamFilter\Support\Whitelist;
use Throwable;

class AbuseIpdbRule implements SpamRule
{
    public function __construct(protected Whitelist $whitelist) {}

    public function key(): string
    {
        return 'abuseipdb';
    }

    public function match(Request $request): ?SpamMatch
    {
        if (! Options::bool(
            'spam_filter_abuseipdb_enabled',
            (bool) config('plugins.spam-filter.general.abuseipdb.enabled', false)
        )) {
            return null;
        }

        if ($this->whitelist->allowsIdentity($request)) {
            return null;
        }

        $ip = ClientIp::get($request);

        if (! PublicIp::isPublic($ip)) {
            return null;
        }

        $apiKey = trim((string) setting('spam_filter_abuseipdb_api_key', ''));

        if ($apiKey === '') {
            return null;
        }

        $threshold = Options::int(
            'spam_filter_abuseipdb_threshold',
            (int) config('plugins.spam-filter.general.abuseipdb.threshold', 75)
        );

        if ($threshold <= 0) {
            return null;
        }

        $maxAge = max(1, Options::int(
            'spam_filter_abuseipdb_max_age_days',
            (int) config('plugins.spam-filter.general.abuseipdb.max_age_days', 90)
        ));

        $cacheTtl = max(1, Options::int(
            'spam_filter_abuseipdb_cache_ttl',
            (int) config('plugins.spam-filter.general.abuseipdb.cache_ttl_minutes', 1440)
        ));

        $timeout = max(1, (int) config('plugins.spam-filter.general.abuseipdb.timeout', 3));
        $url = (string) config('plugins.spam-filter.general.abuseipdb.api_url', 'https://api.abuseipdb.com/api/v2/check');

        // Cache an array so a null score (API failure) is cached too and does not
        // hammer AbuseIPDB on every request.
        $result = Cache::remember(
            'spam-filter:abuseipdb:'.sha1($ip.'|'.$maxAge),
            now()->addMinutes($cacheTtl),
            function () use ($ip, $apiKey, $maxAge, $timeout, $url): array {
                try {
                    $response = Http::withHeaders([
                        'Key' => $apiKey,
                        'Accept' => 'application/json',
                    ])
                        ->timeout($timeout)
                        ->get($url, [
                            'ipAddress' => $ip,
                            'maxAgeInDays' => $maxAge,
                        ]);

                    if (! $response->successful()) {
                        return ['score' => null];
                    }

                    return ['score' => (int) $response->json('data.abuseConfidenceScore', 0)];
                } catch (Throwable) {
                    return ['score' => null];
                }
            }
        );

        $score = $result['score'] ?? null;

        if ($score === null) {
            return Options::bool(
                'spam_filter_abuseipdb_fail_open',
                (bool) config('plugins.spam-filter.general.abuseipdb.fail_open', true)
            )
                ? null
                : new SpamMatch($this->key(), 'ip', 'api_error');
        }

        return $score >= $threshold
            ? new SpamMatch($this->key(), 'ip', (string) $score)
            : null;
    }
}
