<?php

namespace Shaqi\SpamFilter\Http\Middleware;

use Botble\Base\Facades\BaseHelper;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Shaqi\SpamFilter\Services\SpamFilterService;
use Shaqi\SpamFilter\Support\FormRegistry;
use Shaqi\SpamFilter\Support\Options;
use Shaqi\SpamFilter\Support\PenaltyTracker;
use Shaqi\SpamFilter\Support\SpamBlockLogger;
use Symfony\Component\HttpFoundation\Response;

class SpamFilterMiddleware
{
    public function __construct(
        protected SpamFilterService $spamFilter,
        protected SpamBlockLogger $logger,
        protected PenaltyTracker $penalties
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->shouldInspect($request)) {
            return $next($request);
        }

        $matches = $this->spamFilter->inspectAll($request);

        if ($matches === []) {
            return $next($request);
        }

        $globalDryRun = $this->spamFilter->dryRun();
        $realMatch = null;

        foreach ($matches as $match) {
            $isDryRun = $globalDryRun || $this->spamFilter->isDryRunRule($match->rule);

            $this->logger->record($request, $match, $isDryRun);

            if (! $isDryRun && $realMatch === null) {
                $realMatch = $match;
            }
        }

        if (! $realMatch) {
            return $next($request);
        }

        if ($realMatch->rule !== 'ip_blocklist') {
            $this->penalties->record($request);
        }

        return $this->successResponse($request);
    }

    protected function shouldInspect(Request $request): bool
    {
        if (! $this->spamFilter->enabled()) {
            return false;
        }

        $methods = config('plugins.spam-filter.general.methods', ['POST']);

        if (! in_array(strtoupper($request->method()), (array) $methods, true)) {
            return false;
        }

        $adminPrefix = trim((string) BaseHelper::getAdminPrefix(), '/');

        if ($adminPrefix !== '' && ($request->is($adminPrefix) || $request->is($adminPrefix.'/*'))) {
            return false;
        }

        $excludedPaths = config('plugins.spam-filter.general.excluded_paths', []);

        if ((array) $excludedPaths !== [] && Str::is((array) $excludedPaths, $request->path())) {
            return false;
        }

        $routeName = $request->route()?->getName();
        $excludedRoutes = config('plugins.spam-filter.general.excluded_route_names', []);

        if ($routeName && (array) $excludedRoutes !== [] && Str::is((array) $excludedRoutes, $routeName)) {
            return false;
        }

        // API and mobile clients get the same silent-drop contract. The API
        // toggle is independent of the per-form catch-all.
        if ($request->is('api/*')) {
            return Options::bool('spam_filter_filter_api_requests', true);
        }

        // Newsletter is not registered through FormFrontManager, so it gets
        // its own explicit toggle.
        if ($routeName && Str::is('public.newsletter.*', $routeName)) {
            return Options::bool('spam_filter_newsletter_enabled', true);
        }

        $filterAllForms = Options::bool(
            'spam_filter_filter_all_forms',
            (bool) config('plugins.spam-filter.general.filter_all_forms', true)
        );

        if (! FormRegistry::enabledForRequest($request, $filterAllForms)) {
            return false;
        }

        return true;
    }

    protected function successResponse(Request $request): Response
    {
        $message = $this->spamFilter->successMessage($request);

        if ($request->expectsJson() || $request->ajax() || $request->is('api/*')) {
            return response()->json([
                'error' => false,
                'data' => null,
                'message' => $message,
            ]);
        }

        return redirect()->back()->with('success_msg', $message);
    }
}
