<?php

namespace Shaqi\SpamFilter\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Shaqi\SpamFilter\Models\SpamBlockLog;
use Throwable;

class SpamAlertNotifier
{
    public function notify(Request $request, SpamMatch $match): void
    {
        $email = $this->email();
        $webhook = $this->webhook();
        $slack = $this->slack();

        if ($email === '' && $webhook === '' && $slack === '') {
            return;
        }

        $throttle = max(1, Options::int(
            'spam_filter_alert_throttle_minutes',
            (int) config('plugins.spam-filter.general.alerts.throttle_minutes', 60)
        ));

        $cacheKey = 'spam-filter:alert:'.sha1(ClientIp::get($request).'|'.$match->rule);

        if (! Cache::add($cacheKey, true, now()->addMinutes($throttle))) {
            return;
        }

        $payload = [
            'type' => 'block',
            'rule' => $match->rule,
            'field' => $match->field,
            'term' => $match->term,
            'route' => $request->route()?->getName(),
            'path' => '/'.$request->path(),
            'ip' => ClientIp::get($request),
            'user_agent' => $request->userAgent(),
            'blocked_at' => now()->toIso8601String(),
        ];

        $this->deliverBlockAlert($payload, $email, $webhook, $slack);
    }

    /**
     * Count a real (non-dry-run) block and alert when the rate crosses the
     * configured threshold. The counter resets after a quiet window.
     */
    public function trackSpike(): void
    {
        if (! Options::bool(
            'spam_filter_alert_spike_enabled',
            (bool) config('plugins.spam-filter.general.alerts.spike.enabled', true)
        )) {
            return;
        }

        $window = max(1, Options::int(
            'spam_filter_alert_spike_window',
            (int) config('plugins.spam-filter.general.alerts.spike.window_minutes', 10)
        ));

        $threshold = max(1, Options::int(
            'spam_filter_alert_spike_threshold',
            (int) config('plugins.spam-filter.general.alerts.spike.threshold', 20)
        ));

        $state = Cache::get('spam-filter:alert:spike');
        $now = now();

        if (! is_array($state) || (int) ($state['until'] ?? 0) <= $now->timestamp) {
            $state = ['count' => 0, 'until' => $now->copy()->addMinutes($window)->timestamp];
        }

        $state['count'] = (int) $state['count'] + 1;

        Cache::put('spam-filter:alert:spike', $state, $window * 60);

        if ($state['count'] < $threshold) {
            return;
        }

        if ($this->email() === '' && $this->webhook() === '' && $this->slack() === '') {
            return;
        }

        $cooldown = max(1, Options::int(
            'spam_filter_alert_spike_cooldown',
            (int) config('plugins.spam-filter.general.alerts.spike.cooldown_minutes', 60)
        ));

        if (! Cache::add('spam-filter:alert:spike:sent', true, now()->addMinutes($cooldown))) {
            return;
        }

        $this->sendSpikeAlert($state['count'], $window);
    }

    public function sendTest(bool $spike = false): string
    {
        $email = $this->email();
        $webhook = $this->webhook();
        $slack = $this->slack();

        if ($email === '' && $webhook === '' && $slack === '') {
            return 'No alert channels configured; set an email, webhook or Slack webhook first.';
        }

        if ($spike) {
            $this->sendSpikeAlert(20, 10);

            return 'Spike test alert sent to the configured channels.';
        }

        $this->deliverBlockAlert([
            'type' => 'block',
            'rule' => 'test',
            'field' => 'content',
            'term' => 'test',
            'route' => 'public.send.contact',
            'path' => '/contact/send',
            'ip' => '127.0.0.1',
            'user_agent' => 'Spam Filter test alert',
            'blocked_at' => now()->toIso8601String(),
        ], $email, $webhook, $slack);

        return 'Test alert sent to the configured channels.';
    }

    protected function sendSpikeAlert(int $count, int $window): void
    {
        $email = $this->email();
        $webhook = $this->webhook();
        $slack = $this->slack();

        if ($email === '' && $webhook === '' && $slack === '') {
            return;
        }

        $topIp = $this->topValue('ip', $window);
        $topRule = $this->topValue('rule', $window);

        $payload = [
            'type' => 'spike',
            'count' => $count,
            'window_minutes' => $window,
            'top_ip' => $topIp,
            'top_rule' => $topRule,
            'triggered_at' => now()->toIso8601String(),
        ];

        $body = 'Spam Filter spike alert'.PHP_EOL.PHP_EOL
            .$count.' submissions were blocked in the last '.$window.' minutes.';

        $slackText = '*Spam spike*'.PHP_EOL.$count.' blocks in the last '.$window.' minutes.';

        if ($topIp !== null) {
            $body .= PHP_EOL.'Top IP: '.$topIp;
            $slackText .= PHP_EOL.'Top IP: '.$topIp;
        }

        if ($topRule !== null) {
            $body .= PHP_EOL.'Top rule: '.$topRule;
            $slackText .= PHP_EOL.'Top rule: '.$topRule;
        }

        $this->sendEmail($email, 'Spam Filter spike: '.$count.' blocks in '.$window.' minutes', $body);
        $this->sendWebhook($webhook, $payload);
        $this->sendSlack($slack, $slackText);
    }

    protected function deliverBlockAlert(array $payload, string $email, string $webhook, string $slack): void
    {
        $body = 'Spam blocked on '.($payload['route'] ?: $payload['path']).PHP_EOL.PHP_EOL
            .json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

        $slackText = '*Spam blocked*'.PHP_EOL
            .'Rule: '.$payload['rule'].PHP_EOL
            .'Field: '.($payload['field'] ?: '-').PHP_EOL
            .'IP: '.$payload['ip'].PHP_EOL
            .'Route: '.($payload['route'] ?: $payload['path']);

        $this->sendEmail($email, 'Spam Filter: blocked submission', $body);
        $this->sendWebhook($webhook, $payload);
        $this->sendSlack($slack, $slackText);
    }

    protected function topValue(string $column, int $window): ?string
    {
        try {
            $row = SpamBlockLog::query()
                ->where('dry_run', false)
                ->where('created_at', '>=', now()->subMinutes($window))
                ->whereNotNull($column)
                ->selectRaw($column.', count(*) as total')
                ->groupBy($column)
                ->orderByDesc('total')
                ->first();

            $value = $row?->{$column};

            return $value !== null && $value !== '' ? (string) $value : null;
        } catch (Throwable) {
            return null;
        }
    }

    protected function sendEmail(string $email, string $subject, string $body): void
    {
        if ($email === '') {
            return;
        }

        foreach (array_filter(array_map('trim', explode(',', $email))) as $recipient) {
            try {
                Mail::raw($body, function ($message) use ($recipient, $subject): void {
                    $message->to($recipient)->subject($subject);
                });
            } catch (Throwable $exception) {
                Log::warning('Unable to send spam alert email: '.$exception->getMessage());
            }
        }
    }

    protected function sendWebhook(string $webhook, array $payload): void
    {
        if ($webhook === '') {
            return;
        }

        try {
            Http::timeout(5)->post($webhook, $payload);
        } catch (Throwable $exception) {
            Log::warning('Unable to send spam alert webhook: '.$exception->getMessage());
        }
    }

    protected function sendSlack(string $slack, string $text): void
    {
        if ($slack === '') {
            return;
        }

        try {
            Http::timeout(5)->post($slack, ['text' => $text]);
        } catch (Throwable $exception) {
            Log::warning('Unable to send spam alert Slack message: '.$exception->getMessage());
        }
    }

    protected function email(): string
    {
        return trim((string) setting(
            'spam_filter_alert_email',
            config('plugins.spam-filter.general.alerts.email', '')
        ));
    }

    protected function webhook(): string
    {
        return trim((string) setting(
            'spam_filter_alert_webhook',
            config('plugins.spam-filter.general.alerts.webhook', '')
        ));
    }

    protected function slack(): string
    {
        return trim((string) setting(
            'spam_filter_alert_slack_webhook',
            config('plugins.spam-filter.general.alerts.slack_webhook', '')
        ));
    }
}
