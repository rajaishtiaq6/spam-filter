<?php

namespace Shaqi\SpamFilter\Tests;

use Botble\ACL\Models\User;
use Botble\ACL\Services\ActivateUserService;
use Botble\Setting\Models\Setting;
use Botble\Setting\Supports\SettingStore;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Shaqi\SpamFilter\Providers\SpamFilterServiceProvider;
use Tests\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // RefreshDatabase migrates the core tables before this plugin provider
        // is known (the fresh settings table has no activated_plugins row), so
        // register the namespace/provider and run the two plugin migrations by
        // hand for the test database.
        $loader = require base_path('vendor/autoload.php');
        $loader->addPsr4('Shaqi\\SpamFilter\\', platform_path('plugins/spam-filter/src'));

        if (! $this->app->providerIsLoaded(SpamFilterServiceProvider::class)) {
            $this->app->register(SpamFilterServiceProvider::class);
        }

        $this->createSettingsTableIfMissing();
        $this->migrateSpamFilterTables();

        // The migrations above run DDL, and MySQL commits DDL implicitly,
        // which ends the transaction RefreshDatabase opened. Settings written
        // by an earlier test therefore survive its rollback, so clear this
        // plugin's keys to give every test a known starting state.
        Setting::query()->where('key', 'like', 'spam_filter_%')->delete();

        Cache::flush();
        $this->app->make(SettingStore::class)->load(true);
    }

    /**
     * @param  array<string, string>  $settings
     */
    protected function setSettings(array $settings): void
    {
        $store = $this->app->make(SettingStore::class);
        $store->set($settings);
        $store->save();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function makeRequest(array $data, string $ip = '8.8.8.8'): Request
    {
        return Request::create('/contact/send', 'POST', $data, [], [], ['REMOTE_ADDR' => $ip]);
    }

    protected function makeRoutedRequest(array $data, string $ip = '8.8.8.8', string $routeName = 'public.send.contact'): Request
    {
        $request = $this->makeRequest($data, $ip);
        $route = new Route(['POST'], 'contact/send', ['as' => $routeName]);
        $request->setRouteResolver(fn () => $route);

        return $request;
    }

    protected function createAdmin(): User
    {
        $user = new User;
        $user->forceFill([
            'first_name' => 'Super',
            'last_name' => 'Admin',
            'email' => 'spam-filter-admin@example.com',
            'username' => 'spam-filter-admin',
            'password' => Hash::make('password'),
            'super_user' => 1,
            'manage_supers' => 1,
        ]);
        $user->save();

        app(ActivateUserService::class)->activate($user);

        return $user;
    }

    protected function createSettingsTableIfMissing(): void
    {
        if (Schema::hasTable('settings')) {
            return;
        }

        Schema::create('settings', function (Blueprint $table): void {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });
    }

    protected function migrateSpamFilterTables(): void
    {
        foreach ([
            '2026_12_02_000000_create_spam_filter_logs_table.php',
            '2026_12_02_000001_add_dry_run_to_spam_filter_logs_table.php',
            '2026_12_07_000000_add_payload_to_spam_filter_logs_table.php',
        ] as $file) {
            $migration = require platform_path('plugins/spam-filter/database/migrations/'.$file);
            $migration->up();
        }
    }
}
