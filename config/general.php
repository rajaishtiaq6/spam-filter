<?php

use Shaqi\SpamFilter\Rules\AbuseIpdbRule;
use Shaqi\SpamFilter\Rules\BlockedWordsRule;
use Shaqi\SpamFilter\Rules\CloudflareRule;
use Shaqi\SpamFilter\Rules\DisallowedScriptsRule;
use Shaqi\SpamFilter\Rules\DisposableEmailRule;
use Shaqi\SpamFilter\Rules\DnsblRule;
use Shaqi\SpamFilter\Rules\DuplicateRule;
use Shaqi\SpamFilter\Rules\FieldHeuristicsRule;
use Shaqi\SpamFilter\Rules\IpBlocklistRule;
use Shaqi\SpamFilter\Rules\LinkHeuristicsRule;
use Shaqi\SpamFilter\Rules\MixedScriptRule;
use Shaqi\SpamFilter\Rules\RateLimitRule;
use Shaqi\SpamFilter\Rules\RegexRule;
use Shaqi\SpamFilter\Rules\StopForumSpamRule;
use Shaqi\SpamFilter\Rules\UrlLimitRule;

return [
    'enabled' => true,

    'filter_all_forms' => true,

    'words_file' => base_path('spam-words.txt'),

    'fallback_words' => [
        'viagra',
        'cialis',
        'casino',
        'gambling',
        'payday loan',
        'seo services',
    ],

    // Order matters: the IP blocklist runs first, the rate limiter runs last so
    // content rules can reject a request before it consumes a rate-limit slot.
    'rules' => [
        IpBlocklistRule::class,
        CloudflareRule::class,
        BlockedWordsRule::class,
        DisposableEmailRule::class,
        DisallowedScriptsRule::class,
        MixedScriptRule::class,
        RegexRule::class,
        UrlLimitRule::class,
        LinkHeuristicsRule::class,
        DuplicateRule::class,
        FieldHeuristicsRule::class,
        StopForumSpamRule::class,
        AbuseIpdbRule::class,
        DnsblRule::class,
        RateLimitRule::class,
    ],

    'methods' => ['POST'],

    // Member authentication and account writes are not public spam surfaces.
    // Silently dropping a login or password reset would lock users out.
    // slug.create is Botble's admin slug generator (POST ajax/slug/create); it
    // must return the slug string, not the silent-drop JSON envelope.
    'excluded_route_names' => [
        'public.member.*',
        'facebook-data-deletion-request-callback',
        'slug.create',
    ],

    // Botble admin/utility AJAX routes (slug generation, menu, location, member,
    // shortcode UI) do not use the admin URL prefix, so exclude them explicitly.
    'excluded_paths' => [
        'ajax/*',
        '_debugbar/*',
        'telescope/*',
        'horizon/*',
        'livewire/*',
    ],

    'ignored_fields' => [
        '_token',
        '_method',
        'submit',
        'submitter',
        'required_fields',
        'display_fields',
        'agree_terms_and_policy',
        'reference_id',
        'reference_type',
        'reference_url',
        'g-recaptcha-response',
        'h-captcha-response',
        'cf-turnstile-response',
        'math-captcha',
        'password',
        'password_confirmation',
        'current_password',
        'token',
        'valid_from',
    ],

    'ignored_field_patterns' => [
        'honeypot_field*',
        'captcha_*',
    ],

    // The estimate modal fills "subject" with "Painting estimate request - {page
    // title}". Matching that generated text would drop legitimate estimates.
    'ignored_value_prefixes' => [
        'subject' => [
            'Painting estimate request',
        ],
    ],

    // These fields are reduced to their local part (before @) before matching,
    // so .com/.ca terms never block a real email address.
    'email_fields' => [
        'email',
    ],

    'min_term_length' => 3,

    'max_field_scan_length' => 100000,

    'block_cyrillic' => true,

    'scripts' => [
        'cyrillic' => true,
        'cjk' => true,
        'arabic' => true,
        'devanagari' => true,
    ],

    // IP/domain/term exceptions. Whitelisted terms are masked out of scanned
    // text (they do not bypass the whole message).
    'whitelist' => [
        'ips' => [],
        'emails' => [],
        'terms' => [],
    ],

    'blocked_ips' => [],

    'disabled_forms' => [],

    'disabled_rules' => [],

    'dry_run' => false,

    'url_limit' => [
        'enabled' => true,
        'max' => 0,
    ],

    'duplicate' => [
        'enabled' => true,
        'window_minutes' => 10,
    ],

    'disposable_email' => [
        'enabled' => true,
    ],

    'heuristics' => [
        'enabled' => true,
        'max_caps_ratio' => 80,
        'max_repeated_chars' => 5,
        'max_digits_ratio' => 50,
        'block_url_in_name' => true,
    ],

    'regex_rules' => [],

    // Link heuristics: shorteners, raw-IP hosts, punycode/IDN and TLDs that are
    // almost only used by spam. Zero-width characters are checked separately.
    'links' => [
        'enabled' => true,
        'shortener_domains' => [
            'bit.ly',
            'tinyurl.com',
            't.co',
            'goo.gl',
            'is.gd',
            'ow.ly',
            'buff.ly',
            'rebrand.ly',
            'cutt.ly',
            'shorturl.at',
            'rb.gy',
            'lnkd.in',
            't.ly',
            'v.gd',
            's.id',
            'tiny.cc',
            'shorte.st',
            'adf.ly',
            'bit.do',
            'soo.gd',
            'clck.ru',
            'u.to',
            'x.co',
            'po.st',
            'su.pr',
            'twurl.nl',
            'snipurl.com',
            'tr.im',
            'easyurl.net',
            'zi.ma',
        ],
        'suspicious_tlds' => [
            'tk',
            'ml',
            'ga',
            'cf',
            'gq',
            'xyz',
            'top',
            'click',
            'work',
            'loan',
            'review',
            'cam',
            'rest',
            'buzz',
            'monster',
            'sbs',
            'cfd',
            'icu',
            'vip',
            'win',
            'bid',
            'stream',
            'download',
            'racing',
            'party',
            'science',
            'gdn',
            'men',
            'date',
            'quest',
        ],
    ],

    'progressive' => [
        'enabled' => true,
        'threshold' => 5,
        'ban_minutes' => 60,
    ],

    'alerts' => [
        'email' => '',
        'webhook' => '',
        'slack_webhook' => '',
        'throttle_minutes' => 60,
        'spike' => [
            'enabled' => true,
            'threshold' => 20,
            'window_minutes' => 10,
            'cooldown_minutes' => 60,
        ],
    ],

    // Free non-commercial API (20,000 queries/day). Enabled by default and
    // checks IP, email and name; the rule caches results so repeat submissions
    // do not hit the API.
    'stop_forum_spam' => [
        'enabled' => true,
        'check_email' => true,
        'check_username' => true,
        'fail_open' => true,
        'cache_ttl_minutes' => 1440,
        'timeout' => 3,
        'api_url' => 'https://api.stopforumspam.com/api',
    ],

    // Free tier: 1,000 checks/day. Enabled by default but inert until an API
    // key is saved. Only the visitor IP is sent, never the message. Null
    // scores (API failure) are cached too so repeated failures do not burn
    // through the daily quota.
    'abuseipdb' => [
        'enabled' => true,
        'threshold' => 75,
        'max_age_days' => 90,
        'cache_ttl_minutes' => 1440,
        'fail_open' => true,
        'timeout' => 3,
        'api_url' => 'https://api.abuseipdb.com/api/v2/check',
    ],

    // Free DNS-based blocklists. All four zones are on by default; SpamCop is
    // the safest if latency or false positives appear. DNS failures are treated
    // as "not listed".
    'dnsbl' => [
        'enabled' => true,
        'zones' => [
            'spamcop' => 'bl.spamcop.net',
            'uceprotect' => 'dnsbl-1.uceprotect.net',
            'psbl' => 'psbl.surriel.com',
            'spamhaus' => 'zen.spamhaus.org',
        ],
        'enabled_zones' => ['spamcop', 'uceprotect', 'psbl', 'spamhaus'],
        'cache_ttl_minutes' => 360,
    ],

    // Only active behind Cloudflare; non-Cloudflare requests have no headers.
    // trust_ip_header stays off by default: trusting CF-Connecting-IP on an
    // origin that is directly reachable would allow IP spoofing.
    'cloudflare' => [
        'enabled' => true,
        'blocked_countries' => [],
        'block_tor' => true,
        'block_unknown_country' => true,
        'threat_score' => 0,
        'bot_score' => 0,
        'trust_ip_header' => false,
    ],

    'log_retention_days' => 30,

    // Per IP, per form: 1 submission / 10 minutes. Per IP across all forms:
    // 10 submissions / 1 hour. Counters use the application cache store.
    'rate_limit' => [
        'enabled' => true,
        'per_form_max' => 1,
        'per_form_window_minutes' => 10,
        'global_max' => 10,
        'global_window_minutes' => 60,
        'identity_max' => 3,
        'identity_window_minutes' => 60,
        'member_multiplier' => 2,
    ],

    'log' => true,

    'log_throttle_seconds' => 0,

    'success_messages' => [
        'public.send.contact' => 'plugins/spam-filter::spam-filter.success.contact',
        'public.newsletter.subscribe' => 'plugins/spam-filter::spam-filter.success.newsletter',
        'fob-comment.public.comments.store' => 'plugins/spam-filter::spam-filter.success.comment',
        'fob-comment.public.comments.reply' => 'plugins/spam-filter::spam-filter.success.comment',
    ],

    'default_success_message' => 'plugins/spam-filter::spam-filter.success.default',
];
