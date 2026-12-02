<?php

namespace Shaqi\SpamFilter\Rules;

use Illuminate\Http\Request;
use Shaqi\SpamFilter\Contracts\SpamRule;
use Shaqi\SpamFilter\Support\ClientIp;
use Shaqi\SpamFilter\Support\Options;
use Shaqi\SpamFilter\Support\PenaltyTracker;
use Shaqi\SpamFilter\Support\SpamMatch;
use Symfony\Component\HttpFoundation\IpUtils;
use Throwable;

class IpBlocklistRule implements SpamRule
{
    public function __construct(protected PenaltyTracker $penalties) {}

    public function key(): string
    {
        return 'ip_blocklist';
    }

    public function match(Request $request): ?SpamMatch
    {
        if (! Options::bool('spam_filter_ip_blocklist_enabled', true)) {
            return null;
        }

        $ip = ClientIp::get($request);

        if ($ip === '') {
            return null;
        }

        if ($this->penalties->isBanned($ip)) {
            return new SpamMatch($this->key(), null, 'temporary_ban');
        }

        $patterns = Options::lines(
            'spam_filter_blocked_ips',
            (array) config('plugins.spam-filter.general.blocked_ips', [])
        );

        foreach ($patterns as $pattern) {
            try {
                if (IpUtils::checkIp($ip, $pattern)) {
                    return new SpamMatch($this->key(), null, 'manual');
                }
            } catch (Throwable) {
                // Ignore an invalid IP/CIDR pattern.
            }
        }

        return null;
    }
}
