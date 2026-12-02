<?php

namespace Shaqi\SpamFilter\Rules;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Shaqi\SpamFilter\Contracts\SpamRule;
use Shaqi\SpamFilter\Support\Options;
use Shaqi\SpamFilter\Support\SpamMatch;
use Shaqi\SpamFilter\Support\Whitelist;
use Throwable;

class StopForumSpamRule implements SpamRule
{
    public function __construct(protected Whitelist $whitelist) {}

    public function key(): string
    {
        return 'stop_forum_spam';
    }

    public function match(Request $request): ?SpamMatch
    {
        if (! Options::bool(
            'spam_filter_stop_forum_spam_enabled',
            (bool) config('plugins.spam-filter.general.stop_forum_spam.enabled', false)
        )) {
            return null;
        }

        if ($this->whitelist->allowsIdentity($request)) {
            return null;
        }

        $params = ['f' => 'json'];

        $ip = trim((string) $request->ip());

        if ($ip !== '') {
            $params['ip'] = $ip;
        }

        if (Options::bool(
            'spam_filter_stop_forum_spam_check_email',
            (bool) config('plugins.spam-filter.general.stop_forum_spam.check_email', true)
        )) {
            $email = mb_strtolower(trim((string) $request->input('email', '')));

            if ($email !== '') {
                $params['email'] = $email;
            }
        }

        if (Options::bool(
            'spam_filter_stop_forum_spam_check_username',
            (bool) config('plugins.spam-filter.general.stop_forum_spam.check_username', false)
        )) {
            $username = trim((string) $request->input('name', ''));

            if ($username !== '') {
                $params['username'] = $username;
            }
        }

        if (count($params) === 1) {
            return null;
        }

        $cacheKey = 'spam-filter:sfs:'.sha1((string) json_encode($params));
        $cacheTtl = max(1, Options::int(
            'spam_filter_stop_forum_spam_cache_ttl',
            (int) config('plugins.spam-filter.general.stop_forum_spam.cache_ttl_minutes', 1440)
        ));

        $failOpen = Options::bool(
            'spam_filter_stop_forum_spam_fail_open',
            (bool) config('plugins.spam-filter.general.stop_forum_spam.fail_open', true)
        );

        if (Cache::has($cacheKey)) {
            $cached = Cache::get($cacheKey);

            return $cached ? new SpamMatch($this->key(), (string) $cached, (string) $cached) : null;
        }

        try {
            $response = Http::timeout((int) config('plugins.spam-filter.general.stop_forum_spam.timeout', 3))
                ->acceptJson()
                ->get(
                    (string) config(
                        'plugins.spam-filter.general.stop_forum_spam.api_url',
                        'https://api.stopforumspam.com/api'
                    ),
                    $params
                );

            if (! $response->successful()) {
                return $this->onFailure($cacheKey, $failOpen);
            }

            $data = $response->json();

            if (! is_array($data) || (int) ($data['success'] ?? 0) !== 1) {
                return $this->onFailure($cacheKey, $failOpen);
            }

            foreach (['ip', 'email', 'username'] as $field) {
                if (! isset($params[$field])) {
                    continue;
                }

                if ((int) ($data[$field]['appears'] ?? 0) === 1) {
                    Cache::put($cacheKey, $field, now()->addMinutes($cacheTtl));

                    return new SpamMatch($this->key(), $field, $field);
                }
            }

            Cache::put($cacheKey, false, now()->addMinutes($cacheTtl));

            return null;
        } catch (Throwable $exception) {
            Log::warning('StopForumSpam lookup failed: '.$exception->getMessage());

            return $this->onFailure($cacheKey, $failOpen);
        }
    }

    protected function onFailure(string $cacheKey, bool $failOpen): ?SpamMatch
    {
        if ($failOpen) {
            Cache::put($cacheKey, false, now()->addMinutes(5));

            return null;
        }

        Cache::put($cacheKey, 'api_error', now()->addMinutes(5));

        return new SpamMatch($this->key(), null, 'api_error');
    }
}
