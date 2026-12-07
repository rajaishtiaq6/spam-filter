<?php

namespace Shaqi\SpamFilter\Tests;

use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Shaqi\SpamFilter\Http\Middleware\SpamFilterMiddleware;
use Shaqi\SpamFilter\Models\SpamBlockLog;

class MiddlewareTest extends TestCase
{
    public function test_blocked_submission_returns_a_fake_json_success_and_is_logged(): void
    {
        $this->baseSettings();

        $request = $this->middlewareRequest(
            '/contact/send',
            'public.send.contact',
            ['content' => 'Buy viagra now']
        );

        $nextCalled = false;

        $response = $this->middleware()->handle($request, function () use (&$nextCalled) {
            $nextCalled = true;

            return response('next');
        });

        $this->assertFalse($nextCalled);
        $this->assertSame(200, $response->getStatusCode());
        $this->assertFalse($response->getData(true)['error']);
        $this->assertDatabaseHas('spam_filter_logs', [
            'rule' => 'blocked_words',
            'matched_term' => 'viagra',
            'ip' => '8.8.8.8',
            'dry_run' => 0,
        ]);
    }

    public function test_clean_submission_continues_to_the_controller(): void
    {
        $this->baseSettings();

        $request = $this->middlewareRequest(
            '/contact/send',
            'public.send.contact',
            ['content' => 'I would like a painting quote.']
        );

        $nextCalled = false;

        $response = $this->middleware()->handle($request, function () use (&$nextCalled) {
            $nextCalled = true;

            return response('next');
        });

        $this->assertTrue($nextCalled);
        $this->assertSame('next', $response->getContent());
        $this->assertDatabaseCount('spam_filter_logs', 0);
    }

    public function test_html_submission_redirects_back_with_a_success_flash(): void
    {
        $this->baseSettings();

        $request = $this->middlewareRequest(
            '/contact/send',
            'public.send.contact',
            ['content' => 'Buy viagra now'],
            false
        );

        $nextCalled = false;

        $response = $this->middleware()->handle($request, function () use (&$nextCalled) {
            $nextCalled = true;

            return response('next');
        });

        $this->assertFalse($nextCalled);
        $this->assertSame(302, $response->getStatusCode());
    }

    public function test_api_requests_are_inspected_when_the_api_toggle_is_on(): void
    {
        $this->baseSettings(['spam_filter_filter_api_requests' => '1']);

        $request = $this->middlewareRequest('/api/contact', 'api.contact', ['content' => 'viagra']);

        $nextCalled = false;

        $response = $this->middleware()->handle($request, function () use (&$nextCalled) {
            $nextCalled = true;

            return response('next');
        });

        $this->assertFalse($nextCalled);
        $this->assertSame(200, $response->getStatusCode());
        $this->assertFalse($response->getData(true)['error']);
    }

    public function test_api_requests_are_skipped_when_the_api_toggle_is_off(): void
    {
        $this->baseSettings(['spam_filter_filter_api_requests' => '0']);

        $request = $this->middlewareRequest('/api/contact', 'api.contact', ['content' => 'viagra']);

        $nextCalled = false;

        $this->middleware()->handle($request, function () use (&$nextCalled) {
            $nextCalled = true;

            return response('next');
        });

        $this->assertTrue($nextCalled);
    }

    public function test_newsletter_toggle_controls_the_newsletter_route(): void
    {
        $this->baseSettings(['spam_filter_newsletter_enabled' => '0']);

        $offRequest = $this->middlewareRequest(
            '/newsletter/subscribe',
            'public.newsletter.subscribe',
            ['email' => 'viagra@example.com']
        );

        $nextCalled = false;

        $this->middleware()->handle($offRequest, function () use (&$nextCalled) {
            $nextCalled = true;

            return response('next');
        });

        $this->assertTrue($nextCalled);

        $this->setSettings(['spam_filter_newsletter_enabled' => '1']);

        $onRequest = $this->middlewareRequest(
            '/newsletter/subscribe',
            'public.newsletter.subscribe',
            ['email' => 'viagra@example.com']
        );

        $nextCalled = false;

        $this->middleware()->handle($onRequest, function () use (&$nextCalled) {
            $nextCalled = true;

            return response('next');
        });

        $this->assertFalse($nextCalled);
        $this->assertDatabaseHas('spam_filter_logs', [
            'rule' => 'blocked_words',
            'field' => 'email',
            'matched_term' => 'viagra',
        ]);
    }

    public function test_whitelisted_ip_bypasses_the_filter(): void
    {
        $this->baseSettings(['spam_filter_whitelist_ips' => '8.8.8.8']);

        $request = $this->middlewareRequest(
            '/contact/send',
            'public.send.contact',
            ['content' => 'viagra']
        );

        $nextCalled = false;

        $this->middleware()->handle($request, function () use (&$nextCalled) {
            $nextCalled = true;

            return response('next');
        });

        $this->assertTrue($nextCalled);
        $this->assertDatabaseCount('spam_filter_logs', 0);
    }

    public function test_global_dry_run_logs_but_does_not_block(): void
    {
        $this->baseSettings(['spam_filter_dry_run' => '1']);

        $request = $this->middlewareRequest(
            '/contact/send',
            'public.send.contact',
            ['content' => 'viagra']
        );

        $nextCalled = false;

        $this->middleware()->handle($request, function () use (&$nextCalled) {
            $nextCalled = true;

            return response('next');
        });

        $this->assertTrue($nextCalled);
        $this->assertDatabaseHas('spam_filter_logs', [
            'rule' => 'blocked_words',
            'dry_run' => 1,
        ]);
    }

    public function test_rule_dry_run_logs_but_does_not_block(): void
    {
        $this->baseSettings(['spam_filter_dry_run_blocked_words_enabled' => '1']);

        $request = $this->middlewareRequest(
            '/contact/send',
            'public.send.contact',
            ['content' => 'viagra']
        );

        $nextCalled = false;

        $this->middleware()->handle($request, function () use (&$nextCalled) {
            $nextCalled = true;

            return response('next');
        });

        $this->assertTrue($nextCalled);
        $this->assertDatabaseHas('spam_filter_logs', [
            'rule' => 'blocked_words',
            'dry_run' => 1,
        ]);
    }

    public function test_admin_paths_are_skipped(): void
    {
        $this->baseSettings();

        $request = $this->middlewareRequest('/admin/anything', 'admin.test', ['content' => 'viagra']);

        $nextCalled = false;

        $this->middleware()->handle($request, function () use (&$nextCalled) {
            $nextCalled = true;

            return response('next');
        });

        $this->assertTrue($nextCalled);
    }

    public function test_admin_ajax_utilities_are_skipped(): void
    {
        $this->baseSettings();

        $request = $this->middlewareRequest(
            '/ajax/slug/create',
            'slug.create',
            [
                'value' => 'viagra post title',
                'slug_id' => '0',
                'model' => 'Botble\\Blog\\Models\\Post',
            ]
        );

        $nextCalled = false;

        $this->middleware()->handle($request, function () use (&$nextCalled) {
            $nextCalled = true;

            return response('slug-created');
        });

        $this->assertTrue($nextCalled);
        $this->assertDatabaseCount('spam_filter_logs', 0);
    }

    public function test_excluded_route_names_are_skipped(): void
    {
        $this->baseSettings();

        $request = $this->middlewareRequest('/member/login', 'public.member.login', ['content' => 'viagra']);

        $nextCalled = false;

        $this->middleware()->handle($request, function () use (&$nextCalled) {
            $nextCalled = true;

            return response('next');
        });

        $this->assertTrue($nextCalled);
    }

    public function test_api_silent_success_is_json_without_an_accept_header(): void
    {
        $this->baseSettings(['spam_filter_filter_api_requests' => '1']);

        $request = $this->middlewareRequest('/api/contact', 'api.contact', ['content' => 'viagra'], false);

        $nextCalled = false;

        $response = $this->middleware()->handle($request, function () use (&$nextCalled) {
            $nextCalled = true;

            return response('next');
        });

        $this->assertFalse($nextCalled);
        $this->assertStringContainsString('application/json', (string) $response->headers->get('Content-Type'));
    }

    public function test_submission_details_are_stored_when_enabled(): void
    {
        $this->baseSettings(['spam_filter_log_payload' => '1']);

        $request = $this->middlewareRequest(
            '/contact/send',
            'public.send.contact',
            [
                'name' => 'Lead Name',
                'email' => 'lead@example.com',
                'phone' => '+123456789',
                'content' => 'Buy viagra now',
                '_token' => 'secret-token',
                'password' => 'secret-password',
            ]
        );

        $this->middleware()->handle($request, fn () => response('next'));

        $log = SpamBlockLog::query()->latest('id')->firstOrFail();

        $this->assertSame('Lead Name', $log->payload['name']);
        $this->assertSame('lead@example.com', $log->payload['email']);
        $this->assertSame('+123456789', $log->payload['phone']);
        $this->assertSame('Buy viagra now', $log->payload['content']);
        $this->assertArrayNotHasKey('_token', $log->payload);
        $this->assertArrayNotHasKey('password', $log->payload);
    }

    public function test_submission_details_are_not_stored_when_disabled(): void
    {
        $this->baseSettings(['spam_filter_log_payload' => '0']);

        $request = $this->middlewareRequest(
            '/contact/send',
            'public.send.contact',
            ['name' => 'Lead Name', 'content' => 'Buy viagra now']
        );

        $this->middleware()->handle($request, fn () => response('next'));

        $this->assertNull(SpamBlockLog::query()->latest('id')->firstOrFail()->payload);
    }

    protected function baseSettings(array $overrides = []): void
    {
        $this->setSettings(array_merge([
            'spam_filter_enabled' => '1',
            'spam_filter_blocked_words' => 'viagra',
            'spam_filter_blocked_words_enabled' => '1',
            'spam_filter_filter_all_forms' => '1',
            'spam_filter_filter_api_requests' => '1',
            'spam_filter_newsletter_enabled' => '1',
            'spam_filter_rate_limit_enabled' => '0',
            'spam_filter_duplicate_enabled' => '0',
            'spam_filter_heuristics_enabled' => '0',
            'spam_filter_url_limit_enabled' => '0',
            'spam_filter_block_disposable_emails' => '0',
            'spam_filter_cloudflare_enabled' => '0',
            'spam_filter_abuseipdb_enabled' => '0',
            'spam_filter_dnsbl_enabled' => '0',
            'spam_filter_stop_forum_spam_enabled' => '0',
            'spam_filter_block_cyrillic' => '0',
            'spam_filter_block_cjk' => '0',
            'spam_filter_block_arabic' => '0',
            'spam_filter_block_devanagari' => '0',
            'spam_filter_block_mixed_scripts' => '0',
            'spam_filter_link_heuristics_enabled' => '0',
            'spam_filter_dry_run' => '0',
            'spam_filter_dry_run_blocked_words_enabled' => '0',
            'spam_filter_whitelist_ips' => '',
            'spam_filter_whitelist_terms' => '',
        ], $overrides));
    }

    protected function middleware(): SpamFilterMiddleware
    {
        return app(SpamFilterMiddleware::class);
    }

    protected function middlewareRequest(
        string $path,
        string $routeName,
        array $data,
        bool $expectsJson = true,
        string $ip = '8.8.8.8'
    ): Request {
        $server = ['REMOTE_ADDR' => $ip];

        if ($expectsJson) {
            $server['HTTP_ACCEPT'] = 'application/json';
        }

        $request = Request::create($path, 'POST', $data, [], [], $server);
        $route = new Route(['POST'], ltrim($path, '/'), ['as' => $routeName]);
        $request->setRouteResolver(fn () => $route);

        return $request;
    }
}
