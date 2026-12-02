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

        $this->assertSame('1', setting('spam_filter_enabled'));
        $this->assertSame('1', setting('spam_filter_filter_api_requests'));
        $this->assertSame('1', setting('spam_filter_newsletter_enabled'));
        $this->assertNotEmpty(setting('spam_filter_blocked_words'));
        $this->assertSame('0', setting('spam_filter_abuseipdb_enabled'));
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
