<?php

namespace Shaqi\SpamFilter\Contracts;

use Illuminate\Http\Request;
use Shaqi\SpamFilter\Support\SpamMatch;

interface SpamRule
{
    public function key(): string;

    public function match(Request $request): ?SpamMatch;
}
