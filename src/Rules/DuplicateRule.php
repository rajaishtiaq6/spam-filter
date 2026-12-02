<?php

namespace Shaqi\SpamFilter\Rules;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Shaqi\SpamFilter\Contracts\SpamRule;
use Shaqi\SpamFilter\Support\ClientIp;
use Shaqi\SpamFilter\Support\Options;
use Shaqi\SpamFilter\Support\SpamMatch;
use Shaqi\SpamFilter\Support\Whitelist;

class DuplicateRule implements SpamRule
{
    public function __construct(protected Whitelist $whitelist) {}

    public function key(): string
    {
        return 'duplicate';
    }

    public function match(Request $request): ?SpamMatch
    {
        if (! Options::bool(
            'spam_filter_duplicate_enabled',
            (bool) config('plugins.spam-filter.general.duplicate.enabled', true)
        )) {
            return null;
        }

        if ($this->whitelist->allowsIdentity($request)) {
            return null;
        }

        $content = trim((string) $request->input('content', $request->input('message', '')));

        if ($content === '') {
            return null;
        }

        $window = max(1, Options::int(
            'spam_filter_duplicate_window',
            (int) config('plugins.spam-filter.general.duplicate.window_minutes', 10)
        ));

        $hash = sha1(mb_convert_case($content, MB_CASE_FOLD, 'UTF-8'));
        $ip = ClientIp::get($request);
        $email = mb_strtolower(trim((string) $request->input('email', '')));

        $keys = ['spam-filter:duplicate:ip:'.$hash.':'.$ip];

        if ($email !== '') {
            $keys[] = 'spam-filter:duplicate:email:'.$hash.':'.$email;
        }

        foreach ($keys as $key) {
            if (Cache::has($key)) {
                return new SpamMatch($this->key(), 'content', null);
            }
        }

        $expiresAt = now()->addMinutes($window);

        foreach ($keys as $key) {
            Cache::put($key, true, $expiresAt);
        }

        return null;
    }
}
