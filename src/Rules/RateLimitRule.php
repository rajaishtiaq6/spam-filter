<?php

namespace Shaqi\SpamFilter\Rules;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Shaqi\SpamFilter\Contracts\SpamRule;
use Shaqi\SpamFilter\Support\ClientIp;
use Shaqi\SpamFilter\Support\Options;
use Shaqi\SpamFilter\Support\SpamMatch;
use Shaqi\SpamFilter\Support\Whitelist;
use Throwable;

class RateLimitRule implements SpamRule
{
    public function __construct(protected Whitelist $whitelist) {}

    public function key(): string
    {
        return 'rate_limit';
    }

    public function match(Request $request): ?SpamMatch
    {
        if (! $this->enabled()) {
            return null;
        }

        if ($this->whitelist->allowsIdentity($request)) {
            return null;
        }

        $ip = ClientIp::get($request);

        if ($ip === '') {
            return null;
        }

        $multiplier = $this->memberMultiplier();
        $form = (string) ($request->route()?->getName() ?: $request->path());

        $identityMax = $this->settingInt(
            'spam_filter_rate_identity_max',
            (int) config('plugins.spam-filter.general.rate_limit.identity_max', 3)
        ) * $multiplier;

        $identityWindow = $this->settingInt(
            'spam_filter_rate_identity_window',
            (int) config('plugins.spam-filter.general.rate_limit.identity_window_minutes', 60)
        ) * 60;

        foreach (['email', 'phone'] as $field) {
            $value = mb_strtolower(trim((string) $request->input($field, '')));

            if ($value === '') {
                continue;
            }

            $identityKey = 'spam-filter:rate:'.$field.':'.sha1($value);

            if (RateLimiter::tooManyAttempts($identityKey, $identityMax)) {
                return new SpamMatch($this->key(), $field, $field.'_limit');
            }

            RateLimiter::hit($identityKey, $identityWindow);
        }

        $perFormMax = $this->settingInt(
            'spam_filter_rate_per_form_max',
            (int) config('plugins.spam-filter.general.rate_limit.per_form_max', 3)
        ) * $multiplier;

        $perFormWindow = $this->settingInt(
            'spam_filter_rate_per_form_window',
            (int) config('plugins.spam-filter.general.rate_limit.per_form_window_minutes', 10)
        ) * 60;

        $globalMax = $this->settingInt(
            'spam_filter_rate_global_max',
            (int) config('plugins.spam-filter.general.rate_limit.global_max', 10)
        ) * $multiplier;

        $globalWindow = $this->settingInt(
            'spam_filter_rate_global_window',
            (int) config('plugins.spam-filter.general.rate_limit.global_window_minutes', 60)
        ) * 60;

        $formKey = 'spam-filter:rate:form:'.sha1($form).':'.$ip;
        $globalKey = 'spam-filter:rate:global:'.$ip;

        if (RateLimiter::tooManyAttempts($formKey, $perFormMax)) {
            return new SpamMatch($this->key(), null, 'per_form');
        }

        if (RateLimiter::tooManyAttempts($globalKey, $globalMax)) {
            return new SpamMatch($this->key(), null, 'global');
        }

        RateLimiter::hit($formKey, $perFormWindow);
        RateLimiter::hit($globalKey, $globalWindow);

        return null;
    }

    protected function enabled(): bool
    {
        return Options::bool(
            'spam_filter_rate_limit_enabled',
            (bool) config('plugins.spam-filter.general.rate_limit.enabled', true)
        );
    }

    protected function settingInt(string $key, int $default): int
    {
        return max(1, Options::int($key, $default));
    }

    protected function memberMultiplier(): int
    {
        if (! $this->isMember()) {
            return 1;
        }

        return max(1, Options::int(
            'spam_filter_member_rate_multiplier',
            (int) config('plugins.spam-filter.general.rate_limit.member_multiplier', 2)
        ));
    }

    protected function isMember(): bool
    {
        if (! config('auth.guards.member')) {
            return false;
        }

        try {
            return auth()->guard('member')->check();
        } catch (Throwable) {
            return false;
        }
    }
}
