<?php

namespace Shaqi\SpamFilter\Commands;

use Botble\Setting\Facades\Setting;
use Illuminate\Console\Command;
use Shaqi\SpamFilter\Support\SpamWordList;

class SyncSpamWordsCommand extends Command
{
    protected $signature = 'spam-filter:sync-words {--replace : Replace the current list instead of merging}';

    protected $description = 'Sync the blocked-word list from spam-words.txt into the Spam Filter setting';

    public function handle(): int
    {
        $terms = SpamWordList::fromFile();

        if ($terms === []) {
            $this->error('No terms found. Check spam-words.txt or the bundled data file.');

            return self::FAILURE;
        }

        $current = setting('spam_filter_blocked_words');
        $existing = $current === null || $current === ''
            ? []
            : SpamWordList::normalize(preg_split('/\R/u', (string) $current) ?: []);

        $merged = $this->option('replace')
            ? $terms
            : SpamWordList::normalize([...$existing, ...$terms]);

        Setting::set('spam_filter_blocked_words', SpamWordList::toText($merged))->save();

        $this->info(sprintf('Spam filter word list synced: %d terms.', count($merged)));

        return self::SUCCESS;
    }
}
