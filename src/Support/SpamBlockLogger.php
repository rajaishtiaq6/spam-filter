<?php

namespace Shaqi\SpamFilter\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Shaqi\SpamFilter\Models\SpamBlockLog;
use Throwable;

class SpamBlockLogger
{
    public function __construct(protected SpamAlertNotifier $alerts) {}

    public function record(Request $request, SpamMatch $match, bool $dryRun = false): void
    {
        if (! config('plugins.spam-filter.general.log', true)) {
            return;
        }

        $ip = ClientIp::get($request);
        $throttle = (int) config('plugins.spam-filter.general.log_throttle_seconds', 0);

        if ($throttle > 0) {
            $cacheKey = 'spam-filter:log:'.sha1(implode('|', [
                $ip,
                $match->rule,
                (string) $match->field,
                (string) $match->term,
                $dryRun ? 'dry' : 'real',
            ]));

            if (! Cache::add($cacheKey, true, $throttle)) {
                return;
            }
        }

        try {
            SpamBlockLog::query()->create([
                'rule' => Str::limit($match->rule, 50, ''),
                'dry_run' => $dryRun,
                'route_name' => Str::limit((string) $request->route()?->getName(), 191, '') ?: null,
                'path' => Str::limit('/'.$request->path(), 2048, ''),
                'method' => $request->method(),
                'field' => $match->field ? Str::limit($match->field, 191, '') : null,
                'matched_term' => $match->term ? Str::limit($match->term, 191, '') : null,
                'ip' => $ip,
                'user_agent' => $request->userAgent() ? Str::limit($request->userAgent(), 1000, '') : null,
                'payload' => $this->payload($request),
            ]);
        } catch (Throwable $exception) {
            Log::warning('Unable to write spam filter log: '.$exception->getMessage());
        }

        if (! $dryRun) {
            $this->alerts->notify($request, $match);
            $this->alerts->trackSpike();
        }
    }

    /**
     * Store a truncated snapshot of the submitted fields when the admin opts in.
     * Existing installs that have not run the payload migration simply get null.
     */
    protected function payload(Request $request): ?array
    {
        if (! Options::bool('spam_filter_log_payload', false)) {
            return null;
        }

        try {
            if (! Schema::hasColumn('spam_filter_logs', 'payload')) {
                return null;
            }

            $fields = SubmittedFields::snapshot($request);
            $result = [];
            $total = 0;

            foreach ($fields as $key => $value) {
                $value = Str::limit($value, 5000, '...');
                $length = mb_strlen($key) + mb_strlen($value);

                if ($total + $length > 20000) {
                    break;
                }

                $result[$key] = $value;
                $total += $length;
            }

            return $result === [] ? null : $result;
        } catch (Throwable $exception) {
            Log::warning('Unable to build spam filter payload: '.$exception->getMessage());

            return null;
        }
    }
}
