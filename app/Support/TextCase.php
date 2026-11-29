<?php

namespace App\Support;

class TextCase
{
    public static function title(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        $value = trim(preg_replace('/\s+/', ' ', $value) ?? $value);

        if ($value === '') {
            return $value;
        }

        if (function_exists('mb_convert_case')) {
            return mb_convert_case($value, MB_CASE_TITLE, 'UTF-8');
        }

        return ucwords(strtolower($value));
    }
}
