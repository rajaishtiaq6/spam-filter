<?php

namespace Shaqi\SpamFilter\Tests;

use Botble\Setting\Supports\SettingStore;
use Illuminate\Support\Facades\Schema;
use Shaqi\SpamFilter\Plugin;

class PluginTest extends TestCase
{
    public function test_activation_seeds_the_default_settings(): void
    {
        Plugin::activated();

        $this->app->make(SettingStore::class)->load(true);

        $expected = [
            'spam_filter_enabled' => '1',
            'spam_filter_filter_api_requests' => '1',
            'spam_filter_newsletter_enabled' => '1',
            'spam_filter_block_cjk' => '1',
            'spam_filter_block_arabic' => '1',
            'spam_filter_block_devanagari' => '1',
            'spam_filter_block_mixed_scripts' => '1',
            'spam_filter_block_disposable_emails' => '1',
            'spam_filter_url_limit_max' => '0',
            'spam_filter_rate_per_form_max' => '1',
            'spam_filter_cloudflare_enabled' => '1',
            'spam_filter_cloudflare_block_tor' => '1',
            'spam_filter_cloudflare_block_unknown_country' => '1',
            'spam_filter_stop_forum_spam_enabled' => '1',
            'spam_filter_stop_forum_spam_check_username' => '1',
            'spam_filter_abuseipdb_enabled' => '1',
            'spam_filter_dnsbl_enabled' => '1',
            'spam_filter_dnsbl_spamcop' => '1',
            'spam_filter_dnsbl_uceprotect' => '1',
            'spam_filter_dnsbl_psbl' => '1',
            'spam_filter_dnsbl_spamhaus' => '1',
            // Kept per-site for safety/security, not copied from an export.
            'spam_filter_trust_cloudflare_ip' => '0',
            'spam_filter_abuseipdb_api_key' => '',
            'spam_filter_log_payload' => '0',
        ];

        foreach ($expected as $key => $value) {
            $this->assertSame($value, setting($key), $key);
        }

        $this->assertNotEmpty(setting('spam_filter_blocked_words'));
    }

    public function test_activation_merges_new_file_terms_into_an_existing_list(): void
    {
        $this->setSettings([
            'spam_filter_blocked_words' => "site-specific-term\nviagra",
        ]);

        Plugin::activated();

        $this->app->make(SettingStore::class)->load(true);

        $list = (string) setting('spam_filter_blocked_words');

        $this->assertStringContainsString('site-specific-term', $list);
        $this->assertStringContainsString('viagra', $list);
        $this->assertStringContainsString('reddit promotion', $list);
    }

    public function test_activation_seeds_an_empty_list_from_the_file(): void
    {
        $this->setSettings(['spam_filter_blocked_words' => '']);

        Plugin::activated();

        $this->app->make(SettingStore::class)->load(true);

        $this->assertStringContainsString(
            'reddit promotion',
            (string) setting('spam_filter_blocked_words')
        );
    }

    public function test_activate_also_syncs_the_word_list(): void
    {
        $this->setSettings(['spam_filter_blocked_words' => '']);

        Plugin::activate();

        $this->app->make(SettingStore::class)->load(true);

        $this->assertStringContainsString(
            'reddit promotion',
            (string) setting('spam_filter_blocked_words')
        );
    }

    public function test_removal_cleans_up_settings_and_the_logs_table(): void
    {
        Plugin::activated();
        Plugin::remove();

        $this->assertFalse(Schema::hasTable('spam_filter_logs'));
        $this->assertDatabaseMissing('settings', ['key' => 'spam_filter_enabled']);
        $this->assertDatabaseMissing('settings', ['key' => 'spam_filter_blocked_words']);
        $this->assertDatabaseMissing('settings', ['key' => 'spam_filter_newsletter_enabled']);
    }
}
