<?php

namespace Shaqi\SpamFilter\Rules;

use Illuminate\Http\Request;
use Shaqi\SpamFilter\Contracts\SpamRule;
use Shaqi\SpamFilter\Support\Options;
use Shaqi\SpamFilter\Support\SpamMatch;
use Shaqi\SpamFilter\Support\Whitelist;

class DisposableEmailRule implements SpamRule
{
    public function __construct(protected Whitelist $whitelist) {}

    public function key(): string
    {
        return 'disposable_email';
    }

    public function match(Request $request): ?SpamMatch
    {
        if (! Options::bool(
            'spam_filter_block_disposable_emails',
            (bool) config('plugins.spam-filter.general.disposable_email.enabled', false)
        )) {
            return null;
        }

        if ($this->whitelist->allowsIdentity($request)) {
            return null;
        }

        $email = mb_strtolower(trim((string) $request->input('email', '')));
        $at = strrpos($email, '@');

        if ($at === false) {
            return null;
        }

        $domain = substr($email, $at + 1);

        if ($domain === '') {
            return null;
        }

        if (in_array($domain, $this->domains(), true)) {
            return new SpamMatch($this->key(), 'email', $domain);
        }

        return null;
    }

    /**
     * @return array<int, string>
     */
    protected function domains(): array
    {
        $path = platform_path('plugins/spam-filter/resources/data/disposable-email-domains.txt');
        $contents = is_readable($path) ? (string) file_get_contents($path) : '';
        $domains = [];

        foreach (preg_split('/\R/u', $contents) ?: [] as $line) {
            $line = mb_strtolower(trim($line));

            if ($line === '' || str_starts_with($line, '#')) {
                continue;
            }

            $domains[] = $line;
        }

        return array_values(array_unique($domains));
    }
}
