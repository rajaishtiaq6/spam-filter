<?php

namespace Shaqi\SpamFilter\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Shaqi\SpamFilter\Models\SpamBlockLog;
use Throwable;

class SendSpamDigestCommand extends Command
{
    protected $signature = 'spam-filter:send-digest';

    protected $description = 'Email a daily digest of blocked spam to the configured alert address';

    public function handle(): int
    {
        $email = trim((string) setting('spam_filter_alert_email', ''));

        if ($email === '') {
            $this->info('No alert email configured; nothing sent.');

            return self::SUCCESS;
        }

        $since = now()->subDay();
        $total = SpamBlockLog::query()->where('dry_run', false)->where('created_at', '>=', $since)->count();

        if ($total === 0) {
            $this->info('No spam blocked in the last 24 hours; nothing sent.');

            return self::SUCCESS;
        }

        $byRule = SpamBlockLog::query()
            ->where('dry_run', false)
            ->where('created_at', '>=', $since)
            ->select('rule', DB::raw('count(*) as total'))
            ->groupBy('rule')
            ->orderByDesc('total')
            ->get();

        $topIps = SpamBlockLog::query()
            ->where('dry_run', false)
            ->where('created_at', '>=', $since)
            ->whereNotNull('ip')
            ->select('ip', DB::raw('count(*) as total'))
            ->groupBy('ip')
            ->orderByDesc('total')
            ->limit(10)
            ->get();

        $topTerms = SpamBlockLog::query()
            ->where('dry_run', false)
            ->where('created_at', '>=', $since)
            ->whereNotNull('matched_term')
            ->select('matched_term', DB::raw('count(*) as total'))
            ->groupBy('matched_term')
            ->orderByDesc('total')
            ->limit(10)
            ->get();

        $lines = [
            'Spam Filter daily digest',
            'Blocked in the last 24 hours: '.$total,
            '',
            'By rule:',
        ];

        foreach ($byRule as $row) {
            $lines[] = '- '.$row->rule.': '.$row->total;
        }

        $lines[] = '';
        $lines[] = 'Top IPs:';

        foreach ($topIps as $row) {
            $lines[] = '- '.$row->ip.': '.$row->total;
        }

        $lines[] = '';
        $lines[] = 'Top matched terms:';

        foreach ($topTerms as $row) {
            $lines[] = '- '.$row->matched_term.': '.$row->total;
        }

        $subject = 'Spam Filter daily digest: '.$total.' blocked';
        $body = implode(PHP_EOL, $lines);

        foreach (array_filter(array_map('trim', explode(',', $email))) as $recipient) {
            try {
                Mail::raw($body, function ($message) use ($recipient, $subject): void {
                    $message->to($recipient)->subject($subject);
                });
            } catch (Throwable $exception) {
                $this->error('Unable to send digest to '.$recipient.': '.$exception->getMessage());

                return self::FAILURE;
            }
        }

        $this->info('Daily digest sent.');

        return self::SUCCESS;
    }
}
