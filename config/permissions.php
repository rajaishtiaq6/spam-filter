<?php

return [
    [
        'name' => 'Spam Filter',
        'flag' => 'spam-filter.logs.index',
    ],
    [
        'name' => 'Clear Logs',
        'flag' => 'spam-filter.logs.clear',
        'parent_flag' => 'spam-filter.logs.index',
    ],
    [
        'name' => 'Rule Tester',
        'flag' => 'spam-filter.test',
        'parent_flag' => 'spam-filter.logs.index',
    ],
    [
        'name' => 'Settings',
        'flag' => 'spam-filter.settings',
        'parent_flag' => 'spam-filter.logs.index',
    ],
];
