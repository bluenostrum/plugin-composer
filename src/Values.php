<?php

declare(strict_types=1);

namespace Bluenostrum\Composer;

use function is_array;
use function is_string;

/**
 * A value of composer.json read leniently, as the shape a plugin expects or else as nothing, so an
 * entry of an unexpected shape is ignored rather than fatal. JSON decodes an object and an array
 * alike to a PHP array: `{}` reads as the same empty map as `[]`, and a map's numeric key as an
 * integer.
 */
final readonly class Values
{
    /** @return array<mixed> the value when it is an array, else none */
    public static function map(mixed $value): array
    {
        return is_array($value) ? $value : [];
    }

    /** The value when it is a string, else null. */
    public static function string(mixed $value): string|null
    {
        return is_string($value) ? $value : null;
    }

    /**
     * The value when it is a string, its string items in order when it is an array, else none.
     *
     * @return list<string>
     */
    public static function strings(mixed $value): array
    {
        if (is_string($value)) {
            return [$value];
        }

        $strings = [];

        foreach (self::map($value) as $item) {
            if (! is_string($item)) {
                continue;
            }

            $strings[] = $item;
        }

        return $strings;
    }
}
