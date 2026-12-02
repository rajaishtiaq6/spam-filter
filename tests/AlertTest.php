<?php

namespace Shaqi\SpamFilter\Tests;

use Illuminate\Support\Facades\Http;
use Shaqi\SpamFilter\Support\SpamAlertNotifier;

class AlertTest extends TestCase
{
    public function test_spike_alert_is_sent_once_after_the_threshold(): void
    {
        Http::fake();

        $this->setSettings([
            'spam_filter_alert_spike_enabled' => '1',
            'spam_filter_alert_spike_threshold' => '2',
            'spam_filter_alert_spike_window' => '10',
            'spam_filter_alert_spike_cooldown' => '60',
            'spam_filter_alert_webhook' => 'https://example.test/hook',
            'spam_filter_alert_slack_webhook' => 'https://hooks.slack.test/x',
            'spam_filter_alert_email' => '',
        ]);

        $notifier = app(SpamAlertNotifier::class);

        $notifier->trackSpike();
        $notifier->trackSpike();

        Http::assertSent(fn ($request): bool => $request->url() === 'https://example.test/hook'
            && ($request->data()['type'] ?? null) === 'spike'
            && ($request->data()['count'] ?? null) === 2
            && ($request->data()['window_minutes'] ?? null) === 10);

        Http::assertSent(fn ($request): bool => $request->url() === 'https://hooks.slack.test/x'
            && str_contains((string) ($request->data()['text'] ?? ''), 'Spam spike'));

        // A third block is inside the cooldown, so no further alerts.
        $notifier->trackSpike();

        Http::assertSentCount(2);
    }

    public function test_spike_alert_is_skipped_when_no_channel_is_configured(): void
    {
        Http::fake();

        $this->setSettings([
            'spam_filter_alert_spike_enabled' => '1',
            'spam_filter_alert_spike_threshold' => '1',
            'spam_filter_alert_webhook' => '',
            'spam_filter_alert_slack_webhook' => '',
            'spam_filter_alert_email' => '',
        ]);

        app(SpamAlertNotifier::class)->trackSpike();

        Http::assertNothingSent();
    }
}
