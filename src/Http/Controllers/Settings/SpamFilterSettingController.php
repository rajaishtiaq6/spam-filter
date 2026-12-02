<?php

namespace Shaqi\SpamFilter\Http\Controllers\Settings;

use Botble\Base\Http\Responses\BaseHttpResponse;
use Botble\Setting\Http\Controllers\SettingController;
use Illuminate\Http\Request;
use Shaqi\SpamFilter\Forms\Settings\SpamFilterSettingForm;
use Shaqi\SpamFilter\Http\Requests\Settings\SpamFilterSettingRequest;

class SpamFilterSettingController extends SettingController
{
    public function edit(Request $request)
    {
        $group = (string) $request->route('group', 'general');

        $this->pageTitle(trans("plugins/spam-filter::spam-filter.groups.{$group}.title"));

        return SpamFilterSettingForm::create()->renderForm();
    }

    public function update(SpamFilterSettingRequest $request): BaseHttpResponse
    {
        return $this->performUpdate($request->validated());
    }
}
