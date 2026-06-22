<?php

declare(strict_types=1);

namespace Tahiraga\I18nGuard\Support;

final class ArrayFlattener
{
    /**
     * Flatten a nested translation array into dot-keyed leaves.
     *
     * ['invoices' => ['statuses' => ['paid' => 'Paid']]]
     *   => ['invoices.statuses.paid' => true]
     *
     * @param  array<array-key, mixed>  $array
     * @return array<string, true>
     */
    public static function flatten(array $array, string $prefix = ''): array
    {
        $out = [];

        foreach ($array as $key => $value) {
            $path = $prefix === '' ? (string) $key : $prefix.'.'.$key;

            if (is_array($value) && $value !== []) {
                $out += self::flatten($value, $path);
            } else {
                $out[$path] = true;
            }
        }

        return $out;
    }
}
