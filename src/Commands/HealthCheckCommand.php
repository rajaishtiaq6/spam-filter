<?php

namespace Shaqi\SpamFilter\Commands;

use Illuminate\Console\Command;
use Shaqi\SpamFilter\Support\SpamFilterHealth;

class HealthCheckCommand extends Command
{
    protected $signature = 'spam-filter:health';

    protected $description = 'Print Spam Filter configuration health checks';

    public function handle(SpamFilterHealth $health): int
    {
        $rows = array_map(
            fn (array $check): array => [$check['label'], $check['status'], $check['message']],
            $health->checks()
        );

        $this->table(['Check', 'Status', 'Message'], $rows);

        return self::SUCCESS;
    }
}
