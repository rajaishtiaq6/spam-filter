<?php

namespace Shaqi\SpamFilter\Tables;

use Botble\Base\Facades\BaseHelper;
use Botble\Table\Abstracts\TableAbstract;
use Botble\Table\Actions\Action;
use Botble\Table\Actions\DeleteAction;
use Botble\Table\BulkActions\DeleteBulkAction;
use Botble\Table\BulkChanges\SelectBulkChange;
use Botble\Table\Columns\CreatedAtColumn;
use Botble\Table\Columns\FormattedColumn;
use Botble\Table\Columns\IdColumn;
use Botble\Table\HeaderActions\HeaderAction;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;
use Shaqi\SpamFilter\Models\SpamBlockLog;
use Shaqi\SpamFilter\Tables\BulkActions\AllowBulkAction;

class SpamBlockLogTable extends TableAbstract
{
    public function setup(): void
    {
        $this
            ->model(SpamBlockLog::class)
            ->setView('plugins/spam-filter::table')
            ->addFilters([
                SelectBulkChange::make()
                    ->name('rule')
                    ->title(trans('plugins/spam-filter::spam-filter.logs.rule'))
                    ->choices($this->ruleChoices()),
                SelectBulkChange::make()
                    ->name('route_name')
                    ->title(trans('plugins/spam-filter::spam-filter.logs.route'))
                    ->choices($this->routeChoices()),
                SelectBulkChange::make()
                    ->name('dry_run')
                    ->title(trans('plugins/spam-filter::spam-filter.logs.dry_run'))
                    ->choices([0 => trans('plugins/spam-filter::spam-filter.logs.no'), 1 => trans('plugins/spam-filter::spam-filter.logs.yes')]),
            ])
            ->addHeaderActions([
                HeaderAction::make('export')
                    ->label(trans('plugins/spam-filter::spam-filter.logs.export'))
                    ->icon('ti ti-download')
                    ->url(route('spam-filter.logs.export')),
                HeaderAction::make('clear')
                    ->label(trans('plugins/spam-filter::spam-filter.logs.clear'))
                    ->icon('ti ti-trash')
                    ->url('javascript:void(0)')
                    ->attributes(['class' => 'spam-filter-clear-logs-button']),
            ])
            ->addAction(
                Action::make('details')
                    ->route('spam-filter.logs.show')
                    ->label(trans('plugins/spam-filter::spam-filter.logs.details'))
                    ->icon('ti ti-eye')
            )
            ->addAction(
                Action::make('allow')
                    ->route('spam-filter.logs.allow')
                    ->label(trans('plugins/spam-filter::spam-filter.logs.allow'))
                    ->icon('ti ti-check')
                    ->attributes([
                        'onclick' => "return confirm('".addslashes(trans('plugins/spam-filter::spam-filter.logs.allow_confirm'))."')",
                    ])
            )
            ->addAction(
                DeleteAction::make()
                    ->route('spam-filter.logs.destroy')
                    ->permission('spam-filter.logs.clear')
            )
            ->addBulkActions([
                AllowBulkAction::make()->permission('spam-filter.logs.index'),
                DeleteBulkAction::make()->permission('spam-filter.logs.clear'),
            ])
            ->queryUsing(fn (Builder $query) => $query
                ->select([
                    'id',
                    'rule',
                    'dry_run',
                    'route_name',
                    'path',
                    'method',
                    'field',
                    'matched_term',
                    'ip',
                    'user_agent',
                    'created_at',
                ])
                ->latest())
            ->addColumns([
                IdColumn::make(),
                $this->safeColumn('rule', trans('plugins/spam-filter::spam-filter.logs.rule')),
                FormattedColumn::make('dry_run')
                    ->label(trans('plugins/spam-filter::spam-filter.logs.dry_run'))
                    ->renderUsing(fn (FormattedColumn $column) => $column->getValue()
                        ? '<span class="badge bg-warning text-warning-fg">'.e(trans('plugins/spam-filter::spam-filter.logs.yes')).'</span>'
                        : '<span class="badge bg-secondary text-secondary-fg">'.e(trans('plugins/spam-filter::spam-filter.logs.no')).'</span>'),
                $this->safeColumn('route_name', trans('plugins/spam-filter::spam-filter.logs.route')),
                $this->safeColumn('path', trans('plugins/spam-filter::spam-filter.logs.path')),
                $this->safeColumn('method', trans('plugins/spam-filter::spam-filter.logs.method')),
                $this->safeColumn('field', trans('plugins/spam-filter::spam-filter.logs.field')),
                $this->safeColumn('matched_term', trans('plugins/spam-filter::spam-filter.logs.term')),
                $this->safeColumn('ip', trans('plugins/spam-filter::spam-filter.logs.ip')),
                $this->safeColumn('user_agent', trans('plugins/spam-filter::spam-filter.logs.user_agent')),
                CreatedAtColumn::make()->dateFormat(BaseHelper::getDateTimeFormat()),
            ]);
    }

    public function ajax(): JsonResponse
    {
        if (! request()->filled('draw')) {
            request()->merge([
                'draw' => 1,
                'start' => 0,
                'length' => 10,
                'search' => ['value' => '', 'regex' => 'false'],
            ]);
        }

        if (! request()->has('columns')) {
            request()->merge(['columns' => $this->requestColumns()]);
        }

        $columns = (array) request()->input('columns', []);
        $createdAtIndex = 9;

        foreach ($columns as $index => $column) {
            if (($column['data'] ?? '') === 'created_at') {
                $createdAtIndex = (int) $index;

                break;
            }
        }

        $order = request()->input('order');

        if (! is_array($order) || $order === []) {
            $order = [['column' => $createdAtIndex, 'dir' => 'desc']];
        } else {
            foreach ($order as $index => $item) {
                $columnIndex = (int) ($item['column'] ?? 0);
                $columnData = $columns[$columnIndex]['data'] ?? '';

                if (! isset($columns[$columnIndex]) || $columnData === 'row_actions') {
                    $order[$index]['column'] = $createdAtIndex;
                }

                $order[$index]['dir'] = $order[$index]['dir'] ?? 'desc';
            }
        }

        request()->merge(['order' => $order]);

        return parent::ajax();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function requestColumns(): array
    {
        $columns = [];

        foreach ($this->getColumns() as $column) {
            $columns[] = [
                'data' => $column['data'] ?? '',
                'name' => $column['name'] ?? '',
                'searchable' => ($column['searchable'] ?? true) ? 'true' : 'false',
                'orderable' => ($column['orderable'] ?? true) ? 'true' : 'false',
                'search' => ['value' => '', 'regex' => 'false'],
            ];
        }

        return $columns;
    }

    /**
     * @return array<string, string>
     */
    protected function ruleChoices(): array
    {
        $choices = [];

        foreach ([
            'ip_blocklist',
            'cloudflare',
            'blocked_words',
            'disposable_email',
            'disallowed_scripts',
            'mixed_scripts',
            'regex',
            'url_limit',
            'link_heuristics',
            'duplicate',
            'heuristics',
            'stop_forum_spam',
            'abuseipdb',
            'dnsbl',
            'rate_limit',
        ] as $rule) {
            $choices[$rule] = Str::headline($rule);
        }

        return $choices;
    }

    /**
     * @return array<string, string>
     */
    protected function routeChoices(): array
    {
        return SpamBlockLog::query()
            ->whereNotNull('route_name')
            ->distinct()
            ->orderBy('route_name')
            ->pluck('route_name', 'route_name')
            ->all();
    }

    protected function safeColumn(string $name, string $label): FormattedColumn
    {
        return FormattedColumn::make($name)
            ->label($label)
            ->renderUsing(fn (FormattedColumn $column) => e((string) $column->getValue()));
    }
}
