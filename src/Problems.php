<?php

declare(strict_types=1);

namespace Bluenostrum\Composer;

use function array_is_list;
use function array_keys;
use function array_pop;
use function implode;
use function in_array;
use function is_array;
use function is_string;
use function sprintf;
use function trim;

/**
 * The problems found in a project's settings, one line each with its fix, and the checks of the
 * shapes every setting shares: lists, entries with known fields, lists of strings, reasons and
 * paths inside the project. A plugin collects every problem of its settings here and throws
 * InvalidSettings with them at once.
 */
final class Problems
{
    /** @var list<string> */
    private array $problems = [];

    public function add(string $problem): void
    {
        $this->problems[] = $problem;
    }

    /** @return list<string> */
    public function all(): array
    {
        return $this->problems;
    }

    /**
     * One entry of a list of objects, with its allowed fields checked; null when it is no object.
     * $holder names what the entry is in the problem of a field it does not know.
     *
     * @param list<string> $fields
     *
     * @return array<mixed>|null
     */
    public function entry(string $at, mixed $entry, array $fields, string $holder = 'an entry'): array|null
    {
        if (! is_array($entry) || array_is_list($entry)) {
            $this->problems[] = sprintf('%s must be an object of %s.', $at, $this->named($fields));

            return null;
        }

        foreach (array_keys($entry) as $field) {
            if (in_array($field, $fields, true)) {
                continue;
            }

            $this->problems[] = sprintf(
                '%s.%s is no setting: %s holds %s.',
                $at,
                $field,
                $holder,
                $this->named($fields),
            );
        }

        return $entry;
    }

    /**
     * The entries of the list setting at $at; none, with a problem saying what it must be, when
     * the setting is no list.
     *
     * @return array<int, mixed>
     */
    public function list(string $at, mixed $value, string $must = 'a list'): array
    {
        if ($value === null) {
            return [];
        }

        if (is_array($value) && array_is_list($value)) {
            return $value;
        }

        $this->problems[] = sprintf('%s must be %s.', $at, $must);

        return [];
    }

    /**
     * The words joined into a sentence: "a", "a and b", "a, b and c".
     *
     * @param list<string> $words
     */
    private function named(array $words): string
    {
        $last = array_pop($words);

        if ($last === null) {
            return '';
        }

        return $words === [] ? $last : implode(', ', $words) . ' and ' . $last;
    }

    /** Records that $path, held at $at, is absolute or climbs out of the project with "..". */
    public function outside(string $at, string $path): void
    {
        $this->problems[] = sprintf(
            '%s holds "%s", which is no path inside the project: name one relative to the root, without "..".',
            $at,
            $path,
        );
    }

    public function reason(string $at, mixed $reason, string $why, string $what): void
    {
        if (is_string($reason) && trim($reason) !== '') {
            return;
        }

        $this->problems[] = sprintf('%s.reason must say why %s: no %s goes without one.', $at, $why, $what);
    }

    /**
     * The non-empty strings a field lists; none when the field is left out and not required, or
     * with a problem when it holds anything else.
     *
     * @return list<string>
     */
    public function strings(
        string $at,
        string $field,
        mixed $value,
        string $item,
        string $items = '',
        bool $required = false,
    ): array {
        if ($value === null && ! $required) {
            return [];
        }

        if (! is_array($value) || ! array_is_list($value) || $value === []) {
            $this->problems[] = sprintf('%s.%s must list at least one %s.', $at, $field, $item);

            return [];
        }

        $strings = [];

        foreach ($value as $entry) {
            if (! is_string($entry) || trim($entry) === '') {
                $plural = $items === '' ? $item . 's' : $items;

                $this->problems[] = sprintf('%s.%s must hold %s only.', $at, $field, $plural);

                return [];
            }

            $strings[] = $entry;
        }

        return $strings;
    }
}
