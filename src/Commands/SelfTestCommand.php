<?php

namespace Shaqi\SpamFilter\Commands;

use Illuminate\Console\Command;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Shaqi\SpamFilter\Services\SpamFilterService;

class SelfTestCommand extends Command
{
    protected $signature = 'spam-filter:selftest';

    protected $description = 'Run sample submissions through the current spam filter rules';

    public function handle(SpamFilterService $spamFilter): int
    {
        $cases = [
            'legit message' => [
                'data' => [
                    'name' => 'John',
                    'email' => 'john@example.com',
                    'content' => 'I would like a quote for painting my house.',
                ],
                'expected' => null,
            ],
            'blocked word' => [
                'data' => [
                    'name' => 'John',
                    'email' => 'john@example.com',
                    'content' => 'Buy viagra now',
                ],
                'expected' => 'blocked_words',
            ],
            'cyrillic text' => [
                'data' => [
                    'name' => 'Иван',
                    'email' => 'ivan@example.com',
                    'content' => 'hello',
                ],
                'expected' => 'disallowed_scripts',
            ],
            'homoglyph word' => [
                'data' => [
                    'name' => 'John',
                    'email' => 'john@example.com',
                    'content' => "vi\u{0430}gra now",
                ],
                'expected' => 'blocked_words',
            ],
            'real email .com' => [
                'data' => [
                    'name' => 'John',
                    'email' => 'someone@gmail.com',
                    'content' => 'Please call me about a painting estimate.',
                ],
                'expected' => null,
            ],
        ];

        $rows = [];

        foreach ($cases as $name => $case) {
            $request = Request::create('/contact/send', 'POST', $case['data'], [], [], ['REMOTE_ADDR' => '127.0.0.1']);
            $route = new Route(['POST'], 'contact/send', ['as' => 'public.send.contact']);
            $request->setRouteResolver(fn () => $route);

            $match = $spamFilter->inspect($request, ['rate_limit', 'duplicate', 'stop_forum_spam']);
            $actual = $match?->rule;
            $expected = $case['expected'];

            $rows[] = [
                $name,
                $expected ?? 'pass',
                $actual ?? 'pass',
                $actual === $expected ? 'OK' : 'CHECK',
            ];
        }

        $this->table(['Case', 'Expected', 'Actual', 'Result'], $rows);
        $this->line('CHECK means the current settings make the result differ (for example a disabled rule).');

        return self::SUCCESS;
    }
}
