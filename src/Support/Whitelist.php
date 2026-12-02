<?php

namespace Shaqi\SpamFilter\Support;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\IpUtils;
use Throwable;

class Whitelist
{
    public function allowsIdentity(Request $request): bool
    {
        return $this->allowsIp(ClientIp::get($request))
            || $this->allowsEmail((string) $request->input('email', ''));
    }

    public function allowsIp(string $ip): bool
    {
        if ($ip === '') {
            return false;
        }

        foreach ($this->ips() as $pattern) {
            try {
                if (IpUtils::checkIp($ip, $pattern)) {
                    return true;
                }
            } catch (Throwable) {
                // Ignore an invalid IP/CIDR pattern.
            }
        }

        return false;
    }

    public function allowsEmail(string $email): bool
    {
        $email = mb_strtolower(trim($email));

        if ($email === '') {
            return false;
        }

        foreach ($this->emails() as $allowed) {
            $allowed = mb_strtolower(ltrim(trim($allowed), '@'));

            if ($allowed === '') {
                continue;
            }

            if ($allowed === $email) {
                return true;
            }

            if (! str_contains($allowed, '@') && str_ends_with($email, '@'.$allowed)) {
                return true;
            }
        }

        return false;
    }

    public function maskTerms(string $value): string
    {
        $terms = $this->terms();

        if ($terms === [] || $value === '') {
            return $value;
        }

        foreach ($terms as $term) {
            $value = preg_replace(
                '/'.preg_quote($term, '/').'/iu',
                ' ',
                $value
            ) ?? $value;
        }

        return $value;
    }

    /**
     * @return array<int, string>
     */
    public function ips(): array
    {
        return Options::lines(
            'spam_filter_whitelist_ips',
            (array) config('plugins.spam-filter.general.whitelist.ips', [])
        );
    }

    /**
     * @return array<int, string>
     */
    public function emails(): array
    {
        return Options::lines(
            'spam_filter_whitelist_emails',
            (array) config('plugins.spam-filter.general.whitelist.emails', [])
        );
    }

    /**
     * @return array<int, string>
     */
    public function terms(): array
    {
        return Options::lines(
            'spam_filter_whitelist_terms',
            (array) config('plugins.spam-filter.general.whitelist.terms', [])
        );
    }
}
