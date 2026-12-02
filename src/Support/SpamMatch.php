<?php

namespace Shaqi\SpamFilter\Support;

final class SpamMatch
{
    public function __construct(
        public readonly string $rule,
        public readonly ?string $field = null,
        public readonly ?string $term = null
    ) {}
}
