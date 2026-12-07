<?php

use Botble\Base\Facades\AdminHelper;
use Illuminate\Support\Facades\Route;

AdminHelper::registerRoutes(function (): void {
    Route::group(['namespace' => 'Shaqi\SpamFilter\Http\Controllers'], function (): void {
        Route::group(['prefix' => 'settings'], function (): void {
            Route::get('spam-filter', [
                'as' => 'spam-filter.settings',
                'uses' => 'Settings\SpamFilterSettingController@edit',
                'permission' => 'spam-filter.settings',
            ]);

            Route::put('spam-filter', [
                'as' => 'spam-filter.settings.update',
                'uses' => 'Settings\SpamFilterSettingController@update',
                'permission' => 'spam-filter.settings',
            ]);

            Route::get('spam-filter/{group}', [
                'as' => 'spam-filter.settings.group',
                'uses' => 'Settings\SpamFilterSettingController@edit',
                'permission' => 'spam-filter.settings',
            ])->whereIn('group', ['content', 'detection', 'links', 'rate', 'progressive', 'whitelist', 'blocklist', 'cloudflare', 'alerts', 'stop_forum_spam', 'abuseipdb', 'dnsbl', 'logs']);

            Route::put('spam-filter/{group}', [
                'as' => 'spam-filter.settings.group.update',
                'uses' => 'Settings\SpamFilterSettingController@update',
                'permission' => 'spam-filter.settings',
            ])->whereIn('group', ['content', 'detection', 'links', 'rate', 'progressive', 'whitelist', 'blocklist', 'cloudflare', 'alerts', 'stop_forum_spam', 'abuseipdb', 'dnsbl', 'logs']);
        });

        Route::group(['prefix' => 'spam-filter', 'as' => 'spam-filter.'], function (): void {
            Route::get('tools', [
                'as' => 'tools.index',
                'uses' => 'SpamFilterToolsController@index',
                'permission' => 'spam-filter.settings',
            ]);

            Route::get('tools/export', [
                'as' => 'tools.export',
                'uses' => 'SpamFilterToolsController@export',
                'permission' => 'spam-filter.settings',
            ]);

            Route::post('tools/import', [
                'as' => 'tools.import',
                'uses' => 'SpamFilterToolsController@import',
                'permission' => 'spam-filter.settings',
            ]);

            Route::post('tools/sync-words', [
                'as' => 'tools.sync-words',
                'uses' => 'SpamFilterToolsController@syncWords',
                'permission' => 'spam-filter.settings',
            ]);

            Route::match(['get', 'post'], 'logs', [
                'as' => 'logs.index',
                'uses' => 'SpamBlockLogController@index',
                'permission' => 'spam-filter.logs.index',
            ]);

            Route::delete('logs/clear', [
                'as' => 'logs.clear',
                'uses' => 'SpamBlockLogController@clear',
                'permission' => 'spam-filter.logs.clear',
            ]);

            Route::get('logs/export', [
                'as' => 'logs.export',
                'uses' => 'SpamBlockLogController@export',
                'permission' => 'spam-filter.logs.index',
            ]);

            Route::get('logs/{log}/details', [
                'as' => 'logs.show',
                'uses' => 'SpamBlockLogController@show',
                'permission' => 'spam-filter.logs.index',
            ])->wherePrimaryKey();

            Route::get('logs/{log}/allow', [
                'as' => 'logs.allow',
                'uses' => 'SpamBlockLogController@allow',
                'permission' => 'spam-filter.logs.index',
            ])->wherePrimaryKey();

            Route::delete('logs/{log}', [
                'as' => 'logs.destroy',
                'uses' => 'SpamBlockLogController@destroy',
                'permission' => 'spam-filter.logs.clear',
            ])->wherePrimaryKey();

            Route::get('test', [
                'as' => 'test',
                'uses' => 'SpamFilterTestController@index',
                'permission' => 'spam-filter.test',
            ]);

            Route::post('test', [
                'as' => 'test.run',
                'uses' => 'SpamFilterTestController@test',
                'permission' => 'spam-filter.test',
            ]);
        });
    });
});
