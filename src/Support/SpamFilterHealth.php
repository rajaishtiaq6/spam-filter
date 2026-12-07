<?php

namespace Shaqi\SpamFilter\Support;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Schema;
use Shaqi\SpamFilter\Models\SpamBlockLog;
use Throwable;

class SpamFilterHealth
{
    /**
     * @return array<int, array{label: string, status: string, message: string}>
     */
    public function checks(): array
    {
        $checks = [];

        $enabled = Options::bool('spam_filter_enabled', true);
        $checks[] = $this->row('master', $enabled ? 'ok' : 'warning', $enabled ? 'master_on' : 'master_off');

        $dryRun = Options::bool('spam_filter_dry_run', false);
        $checks[] = $this->row('dry_run', $dryRun ? 'warning' : 'ok', $dryRun ? 'dry_run_on' : 'dry_run_off');

        $wordCount = $this->wordCount();
        $checks[] = $this->row(
            'words',
            $wordCount > 0 ? 'ok' : 'warning',
            $wordCount > 0 ? 'words_count' : 'words_empty',
            ['count' => $wordCount]
        );

        $sourceCount = $this->sourceWordCount();
        $checks[] = $this->row(
            'words_source',
            $sourceCount > 0 ? 'ok' : 'warning',
            $sourceCount > 0 ? 'words_source_ok' : 'words_source_missing',
            ['count' => $sourceCount]
        );

        $logsTable = Schema::hasTable('spam_filter_logs');
        $checks[] = $this->row('logs', $logsTable ? 'ok' : 'warning', $logsTable ? 'logs_ok' : 'logs_missing');

        $channels = $this->alertChannels();
        $checks[] = $this->row(
            'alerts',
            $channels === [] ? 'warning' : 'ok',
            $channels === [] ? 'alerts_none' : 'alerts_ok'
        );

        $abuseEnabled = Options::bool(
            'spam_filter_abuseipdb_enabled',
            (bool) config('plugins.spam-filter.general.abuseipdb.enabled', true)
        );
        $abuseKey = trim((string) setting('spam_filter_abuseipdb_api_key', ''));

        if (! $abuseEnabled) {
            $checks[] = $this->row('abuseipdb', 'info', 'abuseipdb_disabled');
        } elseif ($abuseKey === '') {
            $checks[] = $this->row('abuseipdb', 'warning', 'abuseipdb_no_key');
        } else {
            $checks[] = $this->row('abuseipdb', 'ok', 'abuseipdb_ok');
        }

        $cloudflareEnabled = Options::bool(
            'spam_filter_cloudflare_enabled',
            (bool) config('plugins.spam-filter.general.cloudflare.enabled', true)
        );
        $cloudflareTrust = Options::bool(
            'spam_filter_trust_cloudflare_ip',
            (bool) config('plugins.spam-filter.general.cloudflare.trust_ip_header', false)
        );

        if (! $cloudflareEnabled) {
            $checks[] = $this->row('cloudflare', 'info', 'cloudflare_disabled');
        } elseif (! $cloudflareTrust) {
            $checks[] = $this->row('cloudflare', 'warning', 'cloudflare_trust_off');
        } else {
            $checks[] = $this->row('cloudflare', 'ok', 'cloudflare_ok');
        }

        $dnsblEnabled = Options::bool(
            'spam_filter_dnsbl_enabled',
            (bool) config('plugins.spam-filter.general.dnsbl.enabled', true)
        );
        $checks[] = $dnsblEnabled
            ? $this->row('dnsbl', 'info', 'dnsbl_on')
            : $this->row('dnsbl', 'info', 'dnsbl_off');

        $scheduleOk = $this->scheduleOk();
        $checks[] = $this->row(
            'schedule',
            $scheduleOk ? 'ok' : 'warning',
            $scheduleOk ? 'schedule_ok' : 'schedule_missing'
        );

        $lastBlock = $this->lastBlock();
        $checks[] = $lastBlock
            ? $this->row('last_block', 'info', 'last_block_at', ['time' => $lastBlock])
            : $this->row('last_block', 'info', 'last_block_never');

        $checks[] = $this->row('cache', 'info', 'cache_store', ['store' => (string) config('cache.default')]);

        return $checks;
    }

    /**
     * @param  array<string, scalar>  $replace
     * @return array{label: string, status: string, message: string}
     */
    protected function row(string $key, string $status, string $message, array $replace = []): array
    {
        return [
            'label' => trans('plugins/spam-filter::spam-filter.tools.health.'.$key),
            'status' => $status,
            'message' => trans('plugins/spam-filter::spam-filter.tools.health.'.$message, $replace),
        ];
    }

    protected function wordCount(): int
    {
        try {
            $raw = setting('spam_filter_blocked_words');

            if ($raw === null) {
                return count(SpamWordList::fromFile());
            }

            $minLength = (int) config(
                'plugins.spam-filter.general.min_term_length',
                SpamWordList::MIN_TERM_LENGTH
            );

            return count(SpamWordList::normalize(preg_split('/\R/u', (string) $raw) ?: [], $minLength));
        } catch (Throwable) {
            return 0;
        }
    }

    protected function sourceWordCount(): int
    {
        try {
            return count(SpamWordList::fromFile());
        } catch (Throwable) {
            return 0;
        }
    }

    /**
     * @return array<int, string>
     */
    protected function alertChannels(): array
    {
        $channels = [];

        foreach ([
            'spam_filter_alert_email' => 'email',
            'spam_filter_alert_webhook' => 'webhook',
            'spam_filter_alert_slack_webhook' => 'slack',
        ] as $key => $label) {
            if (trim((string) setting($key, '')) !== '') {
                $channels[] = $label;
            }
        }

        return $channels;
    }

    protected function scheduleOk(): bool
    {
        try {
            $commands = collect(app(Schedule::class)->events())
                ->map(fn ($event) => (string) ($event->command ?? ''))
                ->implode(' ');

            return str_contains($commands, 'spam-filter:prune-logs')
                && str_contains($commands, 'spam-filter:send-digest');
        } catch (Throwable) {
            return false;
        }
    }

    protected function lastBlock(): ?string
    {
        try {
            if (! Schema::hasTable('spam_filter_logs')) {
                return null;
            }

            $last = SpamBlockLog::query()
                ->where('dry_run', false)
                ->latest('id')
                ->value('created_at');

            return $last ? (string) $last : null;
        } catch (Throwable) {
            return null;
        }
    }
}
