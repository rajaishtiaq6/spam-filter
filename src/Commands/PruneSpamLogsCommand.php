<?php

namespace Shaqi\SpamFilter\Commands;

use Illuminate\Console\Command;
use Shaqi\SpamFilter\Models\SpamBlockLog;
use Shaqi\SpamFilter\Support\Options;

class PruneSpamLogsCommand extends Command
{
    protected $signature = 'spam-filter:prune-logs';

    protected $description = 'Delete spam filter logs older than the retention setting';

    public function handle(): int
    {
        $days = Options::int(
            'spam_filter_log_retention_days',
            (int) config('plugins.spam-filter.general.log_retention_days', 30)
        );

        if ($days <= 0) {
            $this->info('Log retention is disabled; nothing pruned.');

            return self::SUCCESS;
        }

        $deleted = SpamBlockLog::query()
            ->where('created_at', '<', now()->subDays($days))
            ->delete();

        $this->info(sprintf('Deleted %d spam log rows older than %d days.', $deleted, $days));

        return self::SUCCESS;
    }
}
