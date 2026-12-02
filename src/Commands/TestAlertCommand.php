<?php

namespace Shaqi\SpamFilter\Commands;

use Illuminate\Console\Command;
use Shaqi\SpamFilter\Support\SpamAlertNotifier;

class TestAlertCommand extends Command
{
    protected $signature = 'spam-filter:test-alert {--spike : Send a spike alert instead of a single-block alert}';

    protected $description = 'Send a test alert to the configured email, webhook and Slack channels';

    public function handle(SpamAlertNotifier $alerts): int
    {
        $this->line($alerts->sendTest((bool) $this->option('spike')));

        return self::SUCCESS;
    }
}
