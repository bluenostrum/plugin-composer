<?php

declare(strict_types=1);

namespace Bluenostrum\Composer;

use RuntimeException;

use function implode;
use function sprintf;

/**
 * Thrown when a project's composer.json holds settings a plugin refuses, with every problem at
 * once, one line each with its fix. The plugin's command stops with it before it writes or runs
 * anything.
 */
final class InvalidSettings extends RuntimeException
{
    /**
     * The settings in $file refused for $problems; $fault completes the sentence after the file,
     * as "weakens the PHPStan configuration".
     *
     * @param non-empty-list<string> $problems
     */
    public static function of(string $file, string $fault, array $problems): self
    {
        return new self(sprintf("%s %s:\n- %s", $file, $fault, implode("\n- ", $problems)));
    }
}
