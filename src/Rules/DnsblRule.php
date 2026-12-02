<?php

namespace Shaqi\SpamFilter\Rules;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Shaqi\SpamFilter\Contracts\SpamRule;
use Shaqi\SpamFilter\Support\ClientIp;
use Shaqi\SpamFilter\Support\Options;
use Shaqi\SpamFilter\Support\PublicIp;
use Shaqi\SpamFilter\Support\SpamMatch;
use Shaqi\SpamFilter\Support\Whitelist;
use Throwable;

class DnsblRule implements SpamRule
{
    public function __construct(protected Whitelist $whitelist) {}

    public function key(): string
    {
        return 'dnsbl';
    }

    public function match(Request $request): ?SpamMatch
    {
        if (! Options::bool(
            'spam_filter_dnsbl_enabled',
            (bool) config('plugins.spam-filter.general.dnsbl.enabled', false)
        )) {
            return null;
        }

        if ($this->whitelist->allowsIdentity($request)) {
            return null;
        }

        $ip = ClientIp::get($request);

        // DNSBLs are IPv4-only, and private/reserved addresses are never listed.
        if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) === false || ! PublicIp::isPublic($ip)) {
            return null;
        }

        $zones = (array) config('plugins.spam-filter.general.dnsbl.zones', []);
        $defaultZones = (array) config('plugins.spam-filter.general.dnsbl.enabled_zones', ['spamcop']);
        $cacheTtl = max(1, Options::int(
            'spam_filter_dnsbl_cache_ttl',
            (int) config('plugins.spam-filter.general.dnsbl.cache_ttl_minutes', 360)
        ));

        foreach ($zones as $key => $zone) {
            $key = (string) $key;
            $zone = trim((string) $zone);

            if ($zone === '' || ! Options::bool('spam_filter_dnsbl_'.$key, in_array($key, $defaultZones, true))) {
                continue;
            }

            $lookup = $this->lookupHost($ip, $zone);

            $listed = Cache::remember(
                'spam-filter:dnsbl:'.sha1($lookup),
                now()->addMinutes($cacheTtl),
                fn (): bool => $this->isListed($lookup)
            );

            if ($listed) {
                return new SpamMatch($this->key(), 'ip', $key);
            }
        }

        return null;
    }

    protected function lookupHost(string $ip, string $zone): string
    {
        return implode('.', array_reverse(explode('.', $ip))).'.'.$zone;
    }

    protected function isListed(string $lookup): bool
    {
        try {
            return checkdnsrr($lookup, 'A');
        } catch (Throwable) {
            return false;
        }
    }
}
