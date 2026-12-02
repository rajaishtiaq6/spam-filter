<?php

namespace Shaqi\SpamFilter\Rules;

use Illuminate\Http\Request;
use Shaqi\SpamFilter\Contracts\SpamRule;
use Shaqi\SpamFilter\Support\Options;
use Shaqi\SpamFilter\Support\SpamMatch;
use Shaqi\SpamFilter\Support\SubmittedFields;
use Shaqi\SpamFilter\Support\Whitelist;

class DisallowedScriptsRule implements SpamRule
{
    public function __construct(protected Whitelist $whitelist) {}

    public function key(): string
    {
        return 'disallowed_scripts';
    }

    public function match(Request $request): ?SpamMatch
    {
        if ($this->whitelist->allowsIdentity($request)) {
            return null;
        }

        $scripts = [
            'cyrillic' => [
                'setting' => 'spam_filter_block_cyrillic',
                'default' => (bool) config('plugins.spam-filter.general.block_cyrillic', true),
                'pattern' => '/\p{Cyrillic}/u',
            ],
            'cjk' => [
                'setting' => 'spam_filter_block_cjk',
                'default' => (bool) config('plugins.spam-filter.general.scripts.cjk', false),
                'pattern' => '/[\p{Han}\p{Hiragana}\p{Katakana}\p{Hangul}]/u',
            ],
            'arabic' => [
                'setting' => 'spam_filter_block_arabic',
                'default' => (bool) config('plugins.spam-filter.general.scripts.arabic', false),
                'pattern' => '/\p{Arabic}/u',
            ],
            'devanagari' => [
                'setting' => 'spam_filter_block_devanagari',
                'default' => (bool) config('plugins.spam-filter.general.scripts.devanagari', false),
                'pattern' => '/\p{Devanagari}/u',
            ],
        ];

        $enabled = [];

        foreach ($scripts as $name => $script) {
            if (Options::bool($script['setting'], $script['default'])) {
                $enabled[$name] = $script['pattern'];
            }
        }

        if ($enabled === []) {
            return null;
        }

        foreach (SubmittedFields::fromRequest($request) as $field => $value) {
            $value = $this->whitelist->maskTerms($value);

            foreach ($enabled as $name => $pattern) {
                if (preg_match($pattern, $value) === 1) {
                    return new SpamMatch($this->key(), $field, $name);
                }
            }
        }

        return null;
    }
}
