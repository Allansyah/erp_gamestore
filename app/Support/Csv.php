<?php

namespace App\Support;

class Csv
{
    public static function safe(mixed $value): mixed
    {
        return is_string($value) && preg_match('/^[=+\-@\t\r]/', $value)
            ? "'" . $value
            : $value;
    }
}
