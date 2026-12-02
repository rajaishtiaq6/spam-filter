<?php

namespace Shaqi\SpamFilter\Hooks;

use Botble\Dashboard\Supports\DashboardWidgetInstance;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Shaqi\SpamFilter\Models\SpamBlockLog;

class SpamFilterWidgetHook
{
    public static function addSpamStatsWidget(array $widgets, Collection $widgetSettings): array
    {
        $widgets = (new DashboardWidgetInstance)
            ->setType('stats')
            ->setPermission('spam-filter.logs.index')
            ->setTitle(trans('plugins/spam-filter::spam-filter.widget.total'))
            ->setKey('widget_spam_filter_blocked')
            ->setIcon('ti ti-shield')
            ->setColor('danger')
            ->setStatsTotal(fn (): int => SpamBlockLog::query()->where('dry_run', false)->count())
            ->setRoute(route('spam-filter.logs.index'))
            ->setColumn('col-12 col-md-6 col-lg-3')
            ->init($widgets, $widgetSettings);

        $widgets = (new DashboardWidgetInstance)
            ->setType('stats')
            ->setPermission('spam-filter.logs.index')
            ->setTitle(trans('plugins/spam-filter::spam-filter.widget.today'))
            ->setKey('widget_spam_filter_blocked_today')
            ->setIcon('ti ti-shield-check')
            ->setColor('warning')
            ->setStatsTotal(fn (): int => SpamBlockLog::query()
                ->where('dry_run', false)
                ->whereDate('created_at', today())
                ->count())
            ->setRoute(route('spam-filter.logs.index'))
            ->setColumn('col-12 col-md-6 col-lg-3')
            ->init($widgets, $widgetSettings);

        $widgets = (new DashboardWidgetInstance)
            ->setType('stats')
            ->setPermission('spam-filter.logs.index')
            ->setTitle(trans('plugins/spam-filter::spam-filter.widget.top_term'))
            ->setKey('widget_spam_filter_top_term')
            ->setIcon('ti ti-text-size')
            ->setColor('info')
            ->setStatsTotal(fn (): string => static::topValue('matched_term'))
            ->setRoute(route('spam-filter.logs.index'))
            ->setColumn('col-12 col-md-6 col-lg-3')
            ->init($widgets, $widgetSettings);

        return (new DashboardWidgetInstance)
            ->setType('stats')
            ->setPermission('spam-filter.logs.index')
            ->setTitle(trans('plugins/spam-filter::spam-filter.widget.top_ip'))
            ->setKey('widget_spam_filter_top_ip')
            ->setIcon('ti ti-map-pin')
            ->setColor('success')
            ->setStatsTotal(fn (): string => static::topValue('ip'))
            ->setRoute(route('spam-filter.logs.index'))
            ->setColumn('col-12 col-md-6 col-lg-3')
            ->init($widgets, $widgetSettings);
    }

    protected static function topValue(string $column): string
    {
        $row = SpamBlockLog::query()
            ->where('dry_run', false)
            ->where('created_at', '>=', now()->subDays(7))
            ->whereNotNull($column)
            ->selectRaw($column.', count(*) as total')
            ->groupBy($column)
            ->orderByDesc('total')
            ->first();

        $value = $row?->{$column};

        return $value ? Str::limit((string) $value, 24) : '—';
    }
}
