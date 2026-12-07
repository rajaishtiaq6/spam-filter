<?php

namespace Shaqi\SpamFilter\Http\Controllers;

use Botble\Base\Facades\Assets;
use Botble\Base\Http\Controllers\BaseController;
use Botble\Base\Http\Responses\BaseHttpResponse;
use Botble\Base\Supports\Breadcrumb;
use Shaqi\SpamFilter\Models\SpamBlockLog;
use Shaqi\SpamFilter\Services\SpamAllowService;
use Shaqi\SpamFilter\Tables\SpamBlockLogTable;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SpamBlockLogController extends BaseController
{
    protected function breadcrumb(): Breadcrumb
    {
        return parent::breadcrumb()
            ->add(trans('plugins/spam-filter::spam-filter.logs.title'), route('spam-filter.logs.index'));
    }

    public function index(SpamBlockLogTable $table)
    {
        Assets::addScriptsDirectly('vendor/core/plugins/spam-filter/js/spam-filter.js');

        $table->setAjaxUrl(route('spam-filter.logs.index'));

        $this->pageTitle(trans('plugins/spam-filter::spam-filter.logs.title'));

        return $table->renderTable();
    }

    public function show(SpamBlockLog $log)
    {
        $this->pageTitle(trans('plugins/spam-filter::spam-filter.logs.details_title'));

        return view('plugins/spam-filter::log-details', [
            'log' => $log,
        ]);
    }

    public function clear(): BaseHttpResponse
    {
        SpamBlockLog::query()->delete();

        return $this
            ->httpResponse()
            ->setMessage(trans('plugins/spam-filter::spam-filter.logs.cleared'));
    }

    public function destroy(SpamBlockLog $log): BaseHttpResponse
    {
        $log->delete();

        return $this
            ->httpResponse()
            ->withDeletedSuccessMessage();
    }

    public function export(): StreamedResponse
    {
        return response()->streamDownload(function (): void {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                return;
            }

            fputcsv($handle, [
                'ID',
                'Rule',
                'Dry run',
                'Route',
                'Path',
                'Method',
                'Field',
                'Matched term',
                'IP',
                'User agent',
                'Details',
                'Blocked at',
            ]);

            SpamBlockLog::query()->latest('id')->chunk(500, function ($logs) use ($handle): void {
                foreach ($logs as $log) {
                    fputcsv($handle, [
                        $log->id,
                        $log->rule,
                        $log->dry_run ? 'yes' : 'no',
                        $log->route_name,
                        $log->path,
                        $log->method,
                        $log->field,
                        $log->matched_term,
                        $log->ip,
                        $log->user_agent,
                        $log->payload ? json_encode($log->payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : '',
                        $log->created_at?->toDateTimeString(),
                    ]);
                }
            });

            fclose($handle);
        }, 'spam-filter-logs-'.now()->format('Y-m-d-His').'.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }

    public function allow(SpamBlockLog $log)
    {
        app(SpamAllowService::class)->allow($log);

        return redirect()->back()->with(
            'success_msg',
            trans('plugins/spam-filter::spam-filter.logs.allowed')
        );
    }
}
