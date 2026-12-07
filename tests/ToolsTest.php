<?php

namespace Shaqi\SpamFilter\Tests;

class ToolsTest extends TestCase
{
    public function test_tools_page_renders_the_health_check(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->get(route('spam-filter.tools.index'))
            ->assertOk()
            ->assertSee(trans('plugins/spam-filter::spam-filter.tools.health_title'));
    }

    public function test_export_excludes_the_api_key_by_default(): void
    {
        $this->setSettings([
            'spam_filter_enabled' => '1',
            'spam_filter_abuseipdb_api_key' => 'secret-key',
        ]);

        $admin = $this->createAdmin();

        $response = $this->actingAs($admin)->get(route('spam-filter.tools.export'));

        $response->assertOk();
        $response->assertJsonStructure(['plugin', 'version', 'exported_at', 'settings']);
        $this->assertArrayNotHasKey('spam_filter_abuseipdb_api_key', $response->json('settings'));

        $withSecrets = $this->actingAs($admin)->get(route('spam-filter.tools.export', ['include_secrets' => 1]));

        $withSecrets->assertOk();
        $this->assertSame('secret-key', $withSecrets->json('settings.spam_filter_abuseipdb_api_key'));
    }

    public function test_import_updates_settings(): void
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin)->post(route('spam-filter.tools.import'), [
            'settings_json' => json_encode([
                'settings' => [
                    'spam_filter_alert_spike_threshold' => '21',
                    'not_a_spam_setting' => 'ignored',
                ],
            ]),
        ]);

        $response->assertRedirect(route('spam-filter.tools.index'));
        $this->assertDatabaseHas('settings', [
            'key' => 'spam_filter_alert_spike_threshold',
            'value' => '21',
        ]);
        $this->assertDatabaseMissing('settings', ['key' => 'not_a_spam_setting']);
    }

    public function test_word_list_sync_button_merges_the_file_terms(): void
    {
        $this->setSettings([
            'spam_filter_blocked_words' => "site-specific-term\nviagra",
        ]);

        $admin = $this->createAdmin();

        $response = $this->actingAs($admin)->post(route('spam-filter.tools.sync-words'));

        $response->assertRedirect(route('spam-filter.tools.index'));
        $response->assertSessionHas('success_msg');

        $list = (string) setting('spam_filter_blocked_words');

        $this->assertStringContainsString('site-specific-term', $list);
        $this->assertStringContainsString('reddit promotion', $list);
    }

    public function test_import_rejects_invalid_json(): void
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin)->post(route('spam-filter.tools.import'), [
            'settings_json' => '{not-json',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('error_msg');
    }
}
