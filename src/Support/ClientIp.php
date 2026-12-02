<?php

namespace Shaqi\SpamFilter\Support;

use Illuminate\Http\Request;

class ClientIp
{
    public static function get(Request $request): string
    {
        if (Options::bool('spam_filter_trust_cloudflare_ip', false)) {
            $cloudflareIp = trim((string) $request->header('CF-Connecting-IP'));

            if ($cloudflareIp !== '' && filter_var($cloudflareIp, FILTER_VALIDATE_IP)) {
                return $cloudflareIp;
            }
        }

        return (string) $request->ip();
    }
}
