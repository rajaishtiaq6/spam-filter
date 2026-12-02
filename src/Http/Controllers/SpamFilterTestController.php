<?php

namespace Shaqi\SpamFilter\Http\Controllers;

use Botble\Base\Http\Controllers\BaseController;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Shaqi\SpamFilter\Services\SpamFilterService;

class SpamFilterTestController extends BaseController
{
    public function index()
    {
        $this->pageTitle(trans('plugins/spam-filter::spam-filter.tester.title'));

        return view('plugins/spam-filter::test', [
            'result' => null,
            'input' => [],
        ]);
    }

    public function test(Request $request, SpamFilterService $spamFilter)
    {
        $this->pageTitle(trans('plugins/spam-filter::spam-filter.tester.title'));

        $data = $request->only(['name', 'email', 'phone', 'content']);
        $ip = trim((string) $request->input('ip')) ?: (string) $request->ip();
        $routeName = trim((string) $request->input('route')) ?: 'public.send.contact';
        $path = trim((string) $request->input('path')) ?: '/contact/send';
        $path = '/'.ltrim($path, '/');

        $testRequest = Request::create($path, 'POST', $data, [], [], ['REMOTE_ADDR' => $ip]);
        $testRoute = new Route(['POST'], ltrim($path, '/'), ['as' => $routeName]);
        $testRequest->setRouteResolver(fn () => $testRoute);

        // Rate limit and duplicate rules mutate counters, so the tester skips them.
        $result = $spamFilter->inspect($testRequest, ['rate_limit', 'duplicate']);

        return view('plugins/spam-filter::test', [
            'result' => $result,
            'input' => $request->all(),
        ]);
    }
}
