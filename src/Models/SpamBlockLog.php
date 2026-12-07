<?php

namespace Shaqi\SpamFilter\Models;

use Botble\Base\Models\BaseModel;

class SpamBlockLog extends BaseModel
{
    protected $table = 'spam_filter_logs';

    protected $fillable = [
        'rule',
        'dry_run',
        'route_name',
        'path',
        'method',
        'field',
        'matched_term',
        'ip',
        'user_agent',
        'payload',
    ];

    protected function casts(): array
    {
        return [
            'dry_run' => 'bool',
            'payload' => 'array',
        ];
    }
}
