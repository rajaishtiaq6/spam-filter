<?php

namespace Shaqi\SpamFilter\Tables\BulkActions;

use Botble\Base\Contracts\BaseModel;
use Botble\Base\Http\Responses\BaseHttpResponse;
use Botble\Table\Abstracts\TableBulkActionAbstract;
use Illuminate\Database\Eloquent\Model;
use Shaqi\SpamFilter\Models\SpamBlockLog;
use Shaqi\SpamFilter\Services\SpamAllowService;

class AllowBulkAction extends TableBulkActionAbstract
{
    public function __construct()
    {
        $this->label(trans('plugins/spam-filter::spam-filter.logs.allow'))
            ->confirmationModalButton(trans('plugins/spam-filter::spam-filter.logs.allow'));
    }

    public function dispatch(BaseModel|Model $model, array $ids): BaseHttpResponse
    {
        $allowService = app(SpamAllowService::class);

        $model->newQuery()->whereKey($ids)->each(function (BaseModel|Model $item) use ($allowService): void {
            if ($item instanceof SpamBlockLog) {
                $allowService->allow($item);
            }
        });

        return BaseHttpResponse::make()->setMessage(
            trans('plugins/spam-filter::spam-filter.logs.allowed')
        );
    }
}
