<?php

namespace Shaqi\SpamFilter\Http\Controllers;

use Botble\Base\Http\Controllers\BaseController;
use Botble\Base\Supports\Breadcrumb;
use Botble\Setting\Facades\Setting;
use Botble\Setting\Models\Setting as SettingModel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Shaqi\SpamFilter\Support\SpamFilterHealth;
use Shaqi\SpamFilter\Support\WordListSync;

class SpamFilterToolsController extends BaseController
{
    protected function breadcrumb(): Breadcrumb
    {
        return parent::breadcrumb()
            ->add(trans('plugins/spam-filter::spam-filter.tools.title'), route('spam-filter.tools.index'));
    }

    public function index(SpamFilterHealth $health)
    {
        $this->pageTitle(trans('plugins/spam-filter::spam-filter.tools.title'));

        return view('plugins/spam-filter::tools', [
            'health' => $health->checks(),
        ]);
    }

    public function syncWords(): RedirectResponse
    {
        $count = WordListSync::sync();

        if ($count === 0) {
            return redirect()
                ->route('spam-filter.tools.index')
                ->with('error_msg', trans('plugins/spam-filter::spam-filter.tools.word_list_error'));
        }

        return redirect()
            ->route('spam-filter.tools.index')
            ->with('success_msg', trans('plugins/spam-filter::spam-filter.tools.word_list_success', ['count' => $count]));
    }

    public function export(Request $request): JsonResponse
    {
        $settings = SettingModel::query()
            ->where('key', 'like', 'spam_filter_%')
            ->orderBy('key')
            ->pluck('value', 'key')
            ->all();

        if (! $request->boolean('include_secrets')) {
            unset($settings['spam_filter_abuseipdb_api_key']);
        }

        return response()
            ->json([
                'plugin' => 'spam-filter',
                'version' => 1,
                'exported_at' => now()->toIso8601String(),
                'settings' => $settings,
            ], 200, [], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
            ->withHeaders([
                'Content-Disposition' => 'attachment; filename="spam-filter-settings-'.now()->format('Y-m-d-His').'.json"',
            ]);
    }

    public function import(Request $request)
    {
        $request->validate([
            'settings_file' => ['nullable', 'file', 'mimes:json,txt', 'max:512'],
            'settings_json' => ['nullable', 'string', 'max:500000'],
        ]);

        $file = $request->file('settings_file');
        $path = $file?->getRealPath();
        $raw = $file && $path !== false
            ? (string) file_get_contents($path)
            : (string) $request->input('settings_json', '');

        if (trim($raw) === '') {
            return redirect()->back()->with('error_msg', trans('plugins/spam-filter::spam-filter.tools.import_missing'));
        }

        $decoded = json_decode($raw, true);

        if (! is_array($decoded)) {
            return redirect()->back()->with('error_msg', trans('plugins/spam-filter::spam-filter.tools.import_invalid'));
        }

        $settings = $decoded['settings'] ?? $decoded;

        if (! is_array($settings)) {
            return redirect()->back()->with('error_msg', trans('plugins/spam-filter::spam-filter.tools.import_invalid'));
        }

        $imported = 0;

        foreach ($settings as $key => $value) {
            if (! is_string($key) || ! str_starts_with($key, 'spam_filter_')) {
                continue;
            }

            if (is_bool($value)) {
                $value = $value ? '1' : '0';
            } elseif (is_int($value) || is_float($value)) {
                $value = (string) $value;
            } elseif (! is_string($value)) {
                continue;
            }

            if (mb_strlen($value) > 50000) {
                continue;
            }

            Setting::set($key, $value);
            $imported++;
        }

        if ($imported === 0) {
            return redirect()->back()->with('error_msg', trans('plugins/spam-filter::spam-filter.tools.import_empty'));
        }

        Setting::save();

        return redirect()
            ->route('spam-filter.tools.index')
            ->with('success_msg', trans('plugins/spam-filter::spam-filter.tools.import_success', ['count' => $imported]));
    }
}
