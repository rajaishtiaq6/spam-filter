<?php

namespace Shaqi\SpamFilter\Tests;

use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Shaqi\SpamFilter\Rules\AbuseIpdbRule;
use Shaqi\SpamFilter\Rules\BlockedWordsRule;
use Shaqi\SpamFilter\Rules\CloudflareRule;
use Shaqi\SpamFilter\Rules\DisposableEmailRule;
use Shaqi\SpamFilter\Rules\DnsblRule;
use Shaqi\SpamFilter\Rules\FieldHeuristicsRule;
use Shaqi\SpamFilter\Rules\LinkHeuristicsRule;
use Shaqi\SpamFilter\Rules\MixedScriptRule;
use Shaqi\SpamFilter\Rules\RateLimitRule;
use Shaqi\SpamFilter\Rules\RegexRule;
use Shaqi\SpamFilter\Rules\StopForumSpamRule;
use Shaqi\SpamFilter\Rules\UrlLimitRule;
use Shaqi\SpamFilter\Support\Whitelist;

class RulesTest extends TestCase
{
    public function test_blocked_words_match_whole_words_and_phrases(): void
    {
        $this->setSettings([
            'spam_filter_blocked_words' => "viagra\nclick here\nsex",
            'spam_filter_blocked_words_enabled' => '1',
        ]);

        $rule = app(BlockedWordsRule::class);

        $wholeWord = $rule->match($this->makeRequest(['content' => 'Buy VIAGRA now']));
        $this->assertSame('blocked_words', $wholeWord?->rule);
        $this->assertSame('viagra', $wholeWord?->term);

        $phrase = $rule->match($this->makeRequest(['content' => 'please click here now']));
        $this->assertSame('click here', $phrase?->term);
    }

    public function test_blocked_words_do_not_match_partial_words(): void
    {
        $this->setSettings([
            'spam_filter_blocked_words' => 'sex',
            'spam_filter_blocked_words_enabled' => '1',
        ]);

        $rule = app(BlockedWordsRule::class);

        $this->assertNull($rule->match($this->makeRequest(['content' => 'Essex'])));
        $this->assertSame('sex', $rule->match($this->makeRequest(['content' => 'sex']))?->term);
    }

    public function test_blocked_words_normalise_homoglyphs(): void
    {
        $this->setSettings([
            'spam_filter_blocked_words' => 'viagra',
            'spam_filter_blocked_words_enabled' => '1',
        ]);

        $match = app(BlockedWordsRule::class)->match(
            $this->makeRequest(['content' => "vi\u{0430}gra now"])
        );

        $this->assertSame('viagra', $match?->term);
    }

    public function test_blocked_words_respect_whitelist_terms(): void
    {
        $this->setSettings([
            'spam_filter_blocked_words' => 'viagra',
            'spam_filter_blocked_words_enabled' => '1',
            'spam_filter_whitelist_terms' => 'viagra',
        ]);

        $this->assertNull(app(BlockedWordsRule::class)->match(
            $this->makeRequest(['content' => 'viagra'])
        ));
    }

    public function test_blocked_words_scan_only_the_email_local_part(): void
    {
        $this->setSettings([
            'spam_filter_blocked_words' => "viagra\n.com",
            'spam_filter_blocked_words_enabled' => '1',
        ]);

        $match = app(BlockedWordsRule::class)->match(
            $this->makeRequest(['email' => 'viagra@example.com'])
        );

        $this->assertSame('email', $match?->field);
        $this->assertSame('viagra', $match?->term);
    }

    public function test_blocked_words_can_be_disabled(): void
    {
        $this->setSettings([
            'spam_filter_blocked_words' => 'viagra',
            'spam_filter_blocked_words_enabled' => '0',
        ]);

        $this->assertNull(app(BlockedWordsRule::class)->match(
            $this->makeRequest(['content' => 'viagra'])
        ));
    }

    public function test_regex_rule_matches_and_normalises_homoglyphs(): void
    {
        $this->setSettings([
            'spam_filter_regex_enabled' => '1',
            'spam_filter_regex_rules' => '/\bcasino\b/iu',
        ]);

        $rule = app(RegexRule::class);

        $this->assertSame('regex', $rule->match($this->makeRequest(['content' => 'CASINO']))?->rule);
        $this->assertSame('regex', $rule->match($this->makeRequest(['content' => "ca\u{0455}ino"]))?->rule);
        $this->assertNull($rule->match($this->makeRequest(['content' => 'painting'])));
    }

    public function test_mixed_script_rule(): void
    {
        $this->setSettings(['spam_filter_block_mixed_scripts' => '1']);

        $rule = app(MixedScriptRule::class);

        $match = $rule->match($this->makeRequest(['content' => "Hello \u{043C}\u{0438}\u{0440}"]));
        $this->assertSame('mixed_scripts', $match?->rule);
        $this->assertSame('cyrillic', $match?->term);

        $this->assertNull($rule->match($this->makeRequest(['content' => 'Hello world'])));
        $this->assertNull($rule->match($this->makeRequest(['content' => "\u{041F}\u{0440}\u{0438}\u{0432}\u{0435}\u{0442}"])));
    }

    #[DataProvider('linkCases')]
    public function test_link_heuristics_rule(string $content, string $term): void
    {
        $this->setSettings(['spam_filter_link_heuristics_enabled' => '1']);

        $match = app(LinkHeuristicsRule::class)->match($this->makeRequest(['content' => $content]));

        $this->assertSame('link_heuristics', $match?->rule);
        $this->assertSame($term, $match?->term);
    }

    public static function linkCases(): array
    {
        return [
            'shortener' => ['https://bit.ly/abc', 'shortener'],
            'ip url' => ['http://203.0.113.5/x', 'ip_url'],
            'punycode' => ['http://xn--80ak6aa92e.com', 'punycode'],
            'suspicious tld' => ['http://example.tk', 'suspicious_tld'],
            'zero width' => ["hello\u{200B}world", 'zero_width'],
        ];
    }

    public function test_link_heuristics_allow_a_normal_url(): void
    {
        $this->setSettings(['spam_filter_link_heuristics_enabled' => '1']);

        $this->assertNull(app(LinkHeuristicsRule::class)->match(
            $this->makeRequest(['content' => 'https://example.com/page'])
        ));
    }

    public function test_disposable_email_rule(): void
    {
        $this->setSettings(['spam_filter_block_disposable_emails' => '1']);

        $rule = app(DisposableEmailRule::class);

        $match = $rule->match($this->makeRequest(['email' => 'test@mailinator.com']));
        $this->assertSame('disposable_email', $match?->rule);
        $this->assertSame('mailinator.com', $match?->term);

        $this->assertNull($rule->match($this->makeRequest(['email' => 'test@gmail.com'])));
    }

    public function test_url_limit_rule(): void
    {
        $this->setSettings([
            'spam_filter_url_limit_enabled' => '1',
            'spam_filter_url_limit_max' => '2',
        ]);

        $rule = app(UrlLimitRule::class);

        $match = $rule->match($this->makeRequest([
            'content' => 'https://a.com https://b.com https://c.com',
        ]));

        $this->assertSame('url_limit', $match?->rule);
        $this->assertSame('3', $match?->term);

        $this->assertNull($rule->match($this->makeRequest([
            'content' => 'https://a.com https://b.com',
        ])));
    }

    public function test_field_heuristics_rule(): void
    {
        $this->setSettings(['spam_filter_heuristics_enabled' => '1']);

        $rule = app(FieldHeuristicsRule::class);

        $this->assertSame('caps', $rule->match(
            $this->makeRequest(['content' => str_repeat('A', 45)])
        )?->term);

        $this->assertSame('url_in_name', $rule->match(
            $this->makeRequest(['name' => 'visit https://example.com'])
        )?->term);
    }

    public function test_cloudflare_country_rule(): void
    {
        $this->setSettings([
            'spam_filter_cloudflare_enabled' => '1',
            'spam_filter_cloudflare_blocked_countries' => 'RU',
        ]);

        $request = $this->makeRequest(['content' => 'hello']);
        $request->headers->set('CF-IPCountry', 'RU');

        $match = app(CloudflareRule::class)->match($request);

        $this->assertSame('cloudflare', $match?->rule);
        $this->assertSame('RU', $match?->term);

        $this->assertNull(app(CloudflareRule::class)->match($this->makeRequest(['content' => 'hello'])));
    }

    public function test_abuseipdb_blocks_a_high_score(): void
    {
        Http::fake([
            'api.abuseipdb.com/*' => Http::response([
                'data' => ['abuseConfidenceScore' => 90],
            ]),
        ]);

        $this->setSettings([
            'spam_filter_abuseipdb_enabled' => '1',
            'spam_filter_abuseipdb_api_key' => 'test-key',
            'spam_filter_abuseipdb_threshold' => '75',
        ]);

        $match = app(AbuseIpdbRule::class)->match($this->makeRequest(['content' => 'hello'], '9.9.9.9'));

        $this->assertSame('abuseipdb', $match?->rule);
        $this->assertSame('90', $match?->term);

        Http::assertSent(fn ($request): bool => str_contains($request->url(), 'api.abuseipdb.com')
            && ($request->data()['ipAddress'] ?? null) === '9.9.9.9');
    }

    public function test_abuseipdb_allows_a_low_score_and_private_ips(): void
    {
        Http::fake([
            'api.abuseipdb.com/*' => Http::response([
                'data' => ['abuseConfidenceScore' => 10],
            ]),
        ]);

        $this->setSettings([
            'spam_filter_abuseipdb_enabled' => '1',
            'spam_filter_abuseipdb_api_key' => 'test-key',
            'spam_filter_abuseipdb_threshold' => '75',
        ]);

        $rule = app(AbuseIpdbRule::class);

        $this->assertNull($rule->match($this->makeRequest(['content' => 'hello'], '8.8.8.8')));
        $this->assertNull($rule->match($this->makeRequest(['content' => 'hello'], '192.168.1.5')));
    }

    public function test_abuseipdb_failure_is_fail_open_or_fail_closed_by_setting(): void
    {
        Http::fake([
            'api.abuseipdb.com/*' => Http::response([], 500),
        ]);

        $this->setSettings([
            'spam_filter_abuseipdb_enabled' => '1',
            'spam_filter_abuseipdb_api_key' => 'test-key',
            'spam_filter_abuseipdb_fail_open' => '1',
        ]);

        $rule = app(AbuseIpdbRule::class);
        $this->assertNull($rule->match($this->makeRequest(['content' => 'hello'], '1.1.1.1')));

        $this->setSettings([
            'spam_filter_abuseipdb_fail_open' => '0',
        ]);

        $match = $rule->match($this->makeRequest(['content' => 'hello'], '4.4.4.4'));
        $this->assertSame('api_error', $match?->term);
    }

    public function test_dnsbl_rule_uses_selected_zones(): void
    {
        $this->setSettings(['spam_filter_dnsbl_enabled' => '1']);

        $rule = new class(app(Whitelist::class)) extends DnsblRule
        {
            protected function isListed(string $lookup): bool
            {
                return str_contains($lookup, 'spamcop');
            }
        };

        $match = $rule->match($this->makeRequest(['content' => 'hello'], '8.8.4.4'));
        $this->assertSame('dnsbl', $match?->rule);
        $this->assertSame('spamcop', $match?->term);

        $this->assertNull($rule->match($this->makeRequest(['content' => 'hello'], '192.168.1.5')));
    }

    public function test_stop_forum_spam_rule(): void
    {
        Http::fake([
            'api.stopforumspam.com/*' => Http::response([
                'success' => 1,
                'ip' => ['appears' => 1],
                'email' => ['appears' => 0],
            ]),
        ]);

        $this->setSettings([
            'spam_filter_stop_forum_spam_enabled' => '1',
            'spam_filter_stop_forum_spam_check_email' => '1',
        ]);

        $match = app(StopForumSpamRule::class)->match(
            $this->makeRequest(['email' => 'test@example.com'], '8.8.8.8')
        );

        $this->assertSame('stop_forum_spam', $match?->rule);
        $this->assertSame('ip', $match?->term);
    }

    public function test_rate_limit_rule_blocks_after_the_per_form_limit(): void
    {
        $this->setSettings([
            'spam_filter_rate_limit_enabled' => '1',
            'spam_filter_rate_per_form_max' => '2',
            'spam_filter_rate_per_form_window' => '10',
            'spam_filter_rate_global_max' => '100',
            'spam_filter_rate_identity_max' => '100',
        ]);

        $rule = app(RateLimitRule::class);
        $request = $this->makeRoutedRequest([], '8.8.8.8', 'public.send.contact');

        $this->assertNull($rule->match($request));
        $this->assertNull($rule->match($request));

        $match = $rule->match($request);

        $this->assertSame('rate_limit', $match?->rule);
        $this->assertSame('per_form', $match?->term);
    }
}
