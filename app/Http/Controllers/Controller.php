<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

abstract class Controller
{
    // Numbers from requests (page, id, ids) are read through these instead of (int): on PHP 8.5 an
    // out-of-range value such as ?page=99999999999999999999 makes (int) throw, and "12abc" isn't a number.
    protected function intInput(Request $request, string $key, int $default = 0): int
    {
        return self::toInt($request->input($key), $default);
    }

    protected static function toInt($value, int $default = 0): int
    {
        $int = filter_var($value, FILTER_VALIDATE_INT);

        return $int === false ? $default : $int;
    }

    // "3,7,12" → [3, 7, 12]; anything that is not a positive whole number is dropped.
    protected function idList($value): array
    {
        $ids = array_map(fn ($part) => self::toInt($part), explode(',', (string) $value));

        return array_values(array_filter($ids, fn ($id) => $id > 0));
    }
}
