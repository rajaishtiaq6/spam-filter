<?php

namespace Shaqi\SpamFilter\Commands;

use Illuminate\Console\Command;
use Shaqi\SpamFilter\Support\WordListSync;

class SyncSpamWordsCommand extends Command
{
    protected $signature = 'spam-filter:sync-words {--replace : Replace the current list instead of merging}';

    protected $description = 'Sync the blocked-word list from spam-words.txt into the Spam Filter setting';

    public function handle(): int
    {
        $count = WordListSync::sync((bool) $this->option('replace'));

        if ($count === 0) {
            $this->error('No terms found. Check spam-words.txt or the bundled data file.');

            return self::FAILURE;
        }

        $this->info(sprintf('Spam filter word list synced: %d terms.', $count));

        return self::SUCCESS;
    }
}
