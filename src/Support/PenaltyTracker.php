<?php

namespace Shaqi\SpamFilter\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class PenaltyTracker
{
    public function record(Request $request): void
    {
        if (! Options::bool(
            'spam_filter_progressive_enabled',
            (bool) config('plugins.spam-filter.general.progressive.enabled', true)
        )) {
            return;
        }

        if (Options::bool('spam_filter_dry_run_progressive_enabled', false)) {
            return;
        }

        $ip = ClientIp::get($request);

        if ($ip === '') {
            return;
        }

        $threshold = max(1, Options::int(
            'spam_filter_progressive_threshold',
            (int) config('plugins.spam-filter.general.progressive.threshold', 5)
        ));

        $banMinutes = max(1, Options::int(
            'spam_filter_progressive_ban_minutes',
            (int) config('plugins.spam-filter.general.progressive.ban_minutes', 60)
        ));

        $strikeKey = 'spam-filter:strikes:'.$ip;
        $strikes = (int) Cache::get($strikeKey, 0) + 1;

        Cache::put($strikeKey, $strikes, now()->addHour());

        if ($strikes >= $threshold) {
            Cache::put('spam-filter:ban:'.$ip, true, now()->addMinutes($banMinutes));
            Cache::forget($strikeKey);
        }
    }

    public function isBanned(string $ip): bool
    {
        return $ip !== '' && Cache::has('spam-filter:ban:'.$ip);
    }
}
