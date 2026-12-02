<?php

namespace Shaqi\SpamFilter\Services;

use Botble\Setting\Facades\Setting;
use Illuminate\Support\Facades\Cache;
use Shaqi\SpamFilter\Models\SpamBlockLog;
use Shaqi\SpamFilter\Support\Options;

class SpamAllowService
{
    public function allow(SpamBlockLog $log): void
    {
        $ip = (string) $log->ip;
        $term = (string) $log->matched_term;

        if ($log->rule === 'blocked_words' && $term !== '') {
            $this->appendLine('spam_filter_whitelist_terms', $term);
        } elseif ($log->rule === 'ip_blocklist') {
            if ($term === 'temporary_ban') {
                Cache::forget('spam-filter:ban:'.$ip);
            } else {
                $this->removeLine('spam_filter_blocked_ips', $ip);
            }
        } else {
            $this->appendLine('spam_filter_whitelist_ips', $ip);
        }
    }

    protected function appendLine(string $settingKey, string $value): void
    {
        if ($value === '') {
            return;
        }

        $lines = Options::lines($settingKey);

        if (! in_array($value, $lines, true)) {
            $lines[] = $value;
        }

        Setting::set($settingKey, implode(PHP_EOL, $lines))->save();
    }

    protected function removeLine(string $settingKey, string $value): void
    {
        $lines = array_values(array_filter(
            Options::lines($settingKey),
            fn (string $line): bool => $line !== $value
        ));

        Setting::set($settingKey, implode(PHP_EOL, $lines))->save();
    }
}
