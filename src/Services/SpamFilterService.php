<?php

namespace Shaqi\SpamFilter\Services;

use Illuminate\Contracts\Container\Container;
use Illuminate\Http\Request;
use Shaqi\SpamFilter\Contracts\SpamRule;
use Shaqi\SpamFilter\Support\Options;
use Shaqi\SpamFilter\Support\SpamMatch;

class SpamFilterService
{
    public function __construct(protected Container $container) {}

    public function enabled(): bool
    {
        return Options::bool(
            'spam_filter_enabled',
            (bool) config('plugins.spam-filter.general.enabled', true)
        );
    }

    public function dryRun(): bool
    {
        return Options::bool(
            'spam_filter_dry_run',
            (bool) config('plugins.spam-filter.general.dry_run', false)
        );
    }

    /**
     * @param  array<int, string>  $skip  Rule keys to skip (used by the rule tester).
     */
    public function inspect(Request $request, array $skip = []): ?SpamMatch
    {
        return $this->inspectAll($request, $skip)[0] ?? null;
    }

    /**
     * @param  array<int, string>  $skip
     * @return array<int, SpamMatch>
     */
    public function inspectAll(Request $request, array $skip = []): array
    {
        if (! $this->enabled()) {
            return [];
        }

        $globalDryRun = $this->dryRun();
        $matches = [];

        foreach ((array) config('plugins.spam-filter.general.rules', []) as $ruleClass) {
            $rule = $this->container->make($ruleClass);

            if (! $rule instanceof SpamRule) {
                continue;
            }

            $key = $rule->key();

            if (in_array($key, $skip, true)) {
                continue;
            }

            if ($match = $rule->match($request)) {
                $matches[] = $match;

                if (! $globalDryRun && ! $this->isDryRunRule($key)) {
                    break;
                }
            }
        }

        return $matches;
    }

    public function isDryRunRule(string $key): bool
    {
        return Options::bool('spam_filter_dry_run_'.$key.'_enabled', false);
    }

    public function successMessage(Request $request): string
    {
        $routeName = $request->route()?->getName();
        $messages = (array) config('plugins.spam-filter.general.success_messages', []);

        $key = $routeName && isset($messages[$routeName])
            ? $messages[$routeName]
            : config(
                'plugins.spam-filter.general.default_success_message',
                'plugins/spam-filter::spam-filter.success.default'
            );

        return (string) trans($key);
    }
}
