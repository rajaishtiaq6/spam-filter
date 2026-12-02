<?php

namespace Shaqi\SpamFilter\Providers;

use Botble\Base\Facades\DashboardMenu;
use Botble\Base\Facades\PanelSectionManager;
use Botble\Base\Supports\DashboardMenuItem;
use Botble\Base\Supports\ServiceProvider;
use Botble\Base\Traits\LoadAndPublishDataTrait;
use Botble\Dashboard\Events\RenderingDashboardWidgets;
use Illuminate\Support\Facades\Schedule;
use Shaqi\SpamFilter\Commands\HealthCheckCommand;
use Shaqi\SpamFilter\Commands\PruneSpamLogsCommand;
use Shaqi\SpamFilter\Commands\SelfTestCommand;
use Shaqi\SpamFilter\Commands\SendSpamDigestCommand;
use Shaqi\SpamFilter\Commands\SyncSpamWordsCommand;
use Shaqi\SpamFilter\Commands\TestAlertCommand;
use Shaqi\SpamFilter\Hooks\SpamFilterWidgetHook;
use Shaqi\SpamFilter\Http\Middleware\SpamFilterMiddleware;
use Shaqi\SpamFilter\PanelSections\SpamFilterPanelSection;
use Shaqi\SpamFilter\Services\SpamFilterService;
use Shaqi\SpamFilter\Support\PenaltyTracker;
use Shaqi\SpamFilter\Support\SpamBlockLogger;
use Shaqi\SpamFilter\Support\Whitelist;

class SpamFilterServiceProvider extends ServiceProvider
{
    use LoadAndPublishDataTrait;

    public function register(): void
    {
        $this->app->singleton(SpamFilterService::class);
        $this->app->singleton(SpamBlockLogger::class);
        $this->app->singleton(Whitelist::class);
        $this->app->singleton(PenaltyTracker::class);
    }

    public function boot(): void
    {
        $this
            ->setNamespace('plugins/spam-filter')
            ->loadAndPublishConfigurations(['general', 'permissions'])
            ->loadAndPublishTranslations()
            ->loadAndPublishViews()
            ->loadMigrations()
            ->loadRoutes();

        // Appended after session and CSRF, so redirect()->back() with a flash
        // message works and admin routes are already known. API routes use a
        // separate group and return JSON even when the client prefers HTML.
        $this->app['router']->pushMiddlewareToGroup('web', SpamFilterMiddleware::class);
        $this->app['router']->pushMiddlewareToGroup('api', SpamFilterMiddleware::class);

        $this->commands([
            SyncSpamWordsCommand::class,
            PruneSpamLogsCommand::class,
            SendSpamDigestCommand::class,
            SelfTestCommand::class,
            HealthCheckCommand::class,
            TestAlertCommand::class,
        ]);

        $this->app->booted(function (): void {
            Schedule::command('spam-filter:prune-logs')->daily();
            Schedule::command('spam-filter:send-digest')->dailyAt('08:00');
        });

        $this->app['events']->listen(RenderingDashboardWidgets::class, function (): void {
            add_filter(DASHBOARD_FILTER_ADMIN_LIST, [SpamFilterWidgetHook::class, 'addSpamStatsWidget'], 12, 2);
        });

        PanelSectionManager::default()->beforeRendering(function (): void {
            PanelSectionManager::register(SpamFilterPanelSection::class);
        });

        DashboardMenu::default()->beforeRetrieving(function (): void {
            DashboardMenu::make()->registerItem(
                DashboardMenuItem::make()
                    ->id('cms-plugins-spam-filter')
                    ->priority(435)
                    ->name('plugins/spam-filter::spam-filter.name')
                    ->icon('ti ti-shield')
                    ->permission('spam-filter.logs.index')
            );

            DashboardMenu::make()->registerItem(
                DashboardMenuItem::make()
                    ->id('cms-plugins-spam-filter-logs')
                    ->parentId('cms-plugins-spam-filter')
                    ->priority(1)
                    ->name('plugins/spam-filter::spam-filter.logs.title')
                    ->icon('ti ti-list')
                    ->route('spam-filter.logs.index')
                    ->permission('spam-filter.logs.index')
            );

            DashboardMenu::make()->registerItem(
                DashboardMenuItem::make()
                    ->id('cms-plugins-spam-filter-test')
                    ->parentId('cms-plugins-spam-filter')
                    ->priority(2)
                    ->name('plugins/spam-filter::spam-filter.tester.title')
                    ->icon('ti ti-flask')
                    ->route('spam-filter.test')
                    ->permission('spam-filter.test')
            );

            DashboardMenu::make()->registerItem(
                DashboardMenuItem::make()
                    ->id('cms-plugins-spam-filter-settings')
                    ->parentId('cms-plugins-spam-filter')
                    ->priority(3)
                    ->name('plugins/spam-filter::spam-filter.settings.title')
                    ->icon('ti ti-settings')
                    ->route('spam-filter.settings')
                    ->permission('spam-filter.settings')
            );

            DashboardMenu::make()->registerItem(
                DashboardMenuItem::make()
                    ->id('cms-plugins-spam-filter-tools')
                    ->parentId('cms-plugins-spam-filter')
                    ->priority(4)
                    ->name('plugins/spam-filter::spam-filter.tools.title')
                    ->icon('ti ti-tools')
                    ->route('spam-filter.tools.index')
                    ->permission('spam-filter.settings')
            );
        });
    }
}
