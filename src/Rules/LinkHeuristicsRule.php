<?php

namespace Shaqi\SpamFilter\Rules;

use Illuminate\Http\Request;
use Shaqi\SpamFilter\Contracts\SpamRule;
use Shaqi\SpamFilter\Support\Options;
use Shaqi\SpamFilter\Support\SpamMatch;
use Shaqi\SpamFilter\Support\SubmittedFields;
use Shaqi\SpamFilter\Support\Whitelist;

class LinkHeuristicsRule implements SpamRule
{
    protected const ZERO_WIDTH_PATTERN = '/[\x{200B}\x{200C}\x{200D}\x{FEFF}\x{2060}]/u';

    public function __construct(protected Whitelist $whitelist) {}

    public function key(): string
    {
        return 'link_heuristics';
    }

    public function match(Request $request): ?SpamMatch
    {
        if (! Options::bool(
            'spam_filter_link_heuristics_enabled',
            (bool) config('plugins.spam-filter.general.links.enabled', true)
        )) {
            return null;
        }

        if ($this->whitelist->allowsIdentity($request)) {
            return null;
        }

        $shorteners = (array) config('plugins.spam-filter.general.links.shortener_domains', []);
        $suspiciousTlds = (array) config('plugins.spam-filter.general.links.suspicious_tlds', []);

        foreach (SubmittedFields::fromRequest($request) as $field => $value) {
            $value = $this->whitelist->maskTerms($value);

            if (
                Options::bool('spam_filter_block_zero_width', true)
                && preg_match(self::ZERO_WIDTH_PATTERN, $value) === 1
            ) {
                return new SpamMatch($this->key(), $field, 'zero_width');
            }

            if (! preg_match_all('~https?://[^\s<>"\']+|www\.[^\s<>"\']+~iu', $value, $matches)) {
                continue;
            }

            foreach ($matches[0] as $url) {
                $host = $this->host($url);

                if ($host === '') {
                    continue;
                }

                if (
                    Options::bool('spam_filter_block_url_shorteners', true)
                    && $this->matchesDomain($host, $shorteners)
                ) {
                    return new SpamMatch($this->key(), $field, 'shortener');
                }

                if (
                    Options::bool('spam_filter_block_ip_urls', true)
                    && filter_var($host, FILTER_VALIDATE_IP)
                ) {
                    return new SpamMatch($this->key(), $field, 'ip_url');
                }

                if (
                    Options::bool('spam_filter_block_punycode', true)
                    && str_contains($host, 'xn--')
                ) {
                    return new SpamMatch($this->key(), $field, 'punycode');
                }

                if (
                    Options::bool('spam_filter_block_suspicious_tlds', true)
                    && $this->matchesTld($host, $suspiciousTlds)
                ) {
                    return new SpamMatch($this->key(), $field, 'suspicious_tld');
                }
            }
        }

        return null;
    }

    protected function host(string $url): string
    {
        $url = trim($url, " \t\n\r\0\x0B.,;:!?)]}\"'");

        if (! preg_match('~^https?://~i', $url)) {
            $url = 'http://'.$url;
        }

        $host = parse_url($url, PHP_URL_HOST);

        return $host ? mb_strtolower((string) $host) : '';
    }

    /**
     * @param  array<int, string>  $domains
     */
    protected function matchesDomain(string $host, array $domains): bool
    {
        foreach ($domains as $domain) {
            $domain = mb_strtolower(trim((string) $domain));

            if ($domain !== '' && ($host === $domain || str_ends_with($host, '.'.$domain))) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<int, string>  $tlds
     */
    protected function matchesTld(string $host, array $tlds): bool
    {
        foreach ($tlds as $tld) {
            $tld = mb_strtolower(ltrim(trim((string) $tld), '.'));

            if ($tld !== '' && str_ends_with($host, '.'.$tld)) {
                return true;
            }
        }

        return false;
    }
}
