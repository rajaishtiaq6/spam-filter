<?php

namespace Shaqi\SpamFilter\Support;

class HomoglyphNormalizer
{
    /**
     * Lookalike Cyrillic/Greek letters mapped to their Latin equivalents so
     * obfuscated words (e.g. "viаgra" with a Cyrillic a) still match.
     */
    protected const MAP = [
        'а' => 'a', 'в' => 'b', 'е' => 'e', 'ё' => 'e', 'і' => 'i', 'ј' => 'j',
        'к' => 'k', 'м' => 'm', 'н' => 'h', 'о' => 'o', 'р' => 'p', 'с' => 'c',
        'т' => 't', 'у' => 'y', 'х' => 'x', 'ѕ' => 's', 'ԁ' => 'd', 'ӏ' => 'l',
        'һ' => 'h', 'ԛ' => 'q', 'ԝ' => 'w', 'ɡ' => 'g',
        'А' => 'A', 'В' => 'B', 'Е' => 'E', 'Ё' => 'E', 'І' => 'I', 'Ј' => 'J',
        'К' => 'K', 'М' => 'M', 'Н' => 'H', 'О' => 'O', 'Р' => 'P', 'С' => 'C',
        'Т' => 'T', 'У' => 'Y', 'Х' => 'X', 'Ѕ' => 'S', 'Ԛ' => 'Q', 'Ԝ' => 'W',
        'Ӏ' => 'I',
        'α' => 'a', 'ε' => 'e', 'ι' => 'i', 'κ' => 'k', 'ν' => 'v', 'ο' => 'o',
        'ρ' => 'p', 'τ' => 't', 'υ' => 'u', 'χ' => 'x', 'ω' => 'w',
        'Α' => 'A', 'Β' => 'B', 'Ε' => 'E', 'Ζ' => 'Z', 'Η' => 'H', 'Ι' => 'I',
        'Κ' => 'K', 'Μ' => 'M', 'Ν' => 'N', 'Ο' => 'O', 'Ρ' => 'P', 'Τ' => 'T',
        'Υ' => 'Y', 'Χ' => 'X',
    ];

    public static function normalize(string $value): string
    {
        return strtr($value, self::MAP);
    }
}
