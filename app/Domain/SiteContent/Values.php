<?php

namespace App\Domain\SiteContent;

use BackedEnum;

/** Compares values of the site's content, whatever way the database wrote them down. */
final class Values
{
    public static function same(mixed $one, mixed $other): bool
    {
        return self::plain($one) === self::plain($other);
    }

    private static function plain(mixed $value): mixed
    {
        if (is_array($value)) {
            // MySQL keeps the keys of a JSON object in an order of its own.
            if (! array_is_list($value)) {
                ksort($value);
            }

            // An empty list and none at all look the same on the site.
            return $value === [] ? null : array_map(self::plain(...), $value);
        }

        return match (true) {
            $value instanceof BackedEnum => (string) $value->value,
            is_bool($value) => $value ? '1' : '0',
            $value === null, $value === '' => null,
            default => (string) $value,
        };
    }
}
