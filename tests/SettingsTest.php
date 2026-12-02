<?php

namespace Shaqi\SpamFilter\Tests;

use Shaqi\SpamFilter\Support\SpamFilterHealth;

class SettingsTest extends TestCase
{
    public function test_all_settings_pages_render(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->get(route('spam-filter.settings'))
            ->assertStatus(200, 'general');

        foreach ([
            'content',
            'detection',
            'links',
            'rate',
            'progressive',
            'whitelist',
            'blocklist',
            'cloudflare',
            'alerts',
            'stop_forum_spam',
            'abuseipdb',
            'dnsbl',
            'logs',
        ] as $group) {
            $this->actingAs($admin)
                ->get(route('spam-filter.settings.group', $group))
                ->assertStatus(200, $group);
        }
    }

    public function test_new_settings_pages_contain_the_expected_toggles(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->get(route('spam-filter.settings.group', 'content'))
            ->assertSee('Block mixed-script text');

        $this->actingAs($admin)
            ->get(route('spam-filter.settings.group', 'links'))
            ->assertSee('Block URL shorteners')
            ->assertSee('Block zero-width characters');

        $this->actingAs($admin)
            ->get(route('spam-filter.settings.group', 'alerts'))
            ->assertSee('Slack webhook URL')
            ->assertSee('Enable spike alerts');

        $this->actingAs($admin)
            ->get(route('spam-filter.settings.group', 'abuseipdb'))
            ->assertSee('Enable AbuseIPDB');

        $this->actingAs($admin)
            ->get(route('spam-filter.settings.group', 'dnsbl'))
            ->assertSee('Enable DNSBL checks');
    }

    public function test_the_old_combined_external_page_is_gone(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->get(route('spam-filter.settings.group', 'external'))
            ->assertNotFound();
    }

    public function test_general_settings_update_persists_the_api_and_newsletter_toggles(): void
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin)->put(route('spam-filter.settings.update'), [
            'spam_filter_enabled' => '1',
            'spam_filter_dry_run' => '0',
            'spam_filter_filter_all_forms' => '1',
            'spam_filter_filter_api_requests' => '0',
            'spam_filter_newsletter_enabled' => '0',
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('settings', [
            'key' => 'spam_filter_filter_api_requests',
            'value' => '0',
        ]);
        $this->assertDatabaseHas('settings', [
            'key' => 'spam_filter_newsletter_enabled',
            'value' => '0',
        ]);
    }

    public function test_alerts_update_rejects_an_invalid_slack_url(): void
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin)->put(
            route('spam-filter.settings.group.update', 'alerts'),
            ['spam_filter_alert_slack_webhook' => 'not-a-url']
        );

        $response->assertSessionHasErrors('spam_filter_alert_slack_webhook');
    }

    public function test_health_check_flags_abuseipdb_without_an_api_key(): void
    {
        $this->setSettings([
            'spam_filter_abuseipdb_enabled' => '1',
            'spam_filter_abuseipdb_api_key' => '',
        ]);

        $abuseCheck = collect(app(SpamFilterHealth::class)->checks())
            ->firstWhere('label', trans('plugins/spam-filter::spam-filter.tools.health.abuseipdb'));

        $this->assertSame('warning', $abuseCheck['status']);
        $this->assertSame(
            trans('plugins/spam-filter::spam-filter.tools.health.abuseipdb_no_key'),
            $abuseCheck['message']
        );
    }

    public function test_health_check_flags_cloudflare_without_ip_trust(): void
    {
        $this->setSettings([
            'spam_filter_cloudflare_enabled' => '1',
            'spam_filter_trust_cloudflare_ip' => '0',
        ]);

        $cloudflareCheck = collect(app(SpamFilterHealth::class)->checks())
            ->firstWhere('label', trans('plugins/spam-filter::spam-filter.tools.health.cloudflare'));

        $this->assertSame('warning', $cloudflareCheck['status']);
    }
}
