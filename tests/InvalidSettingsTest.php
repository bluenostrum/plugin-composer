<?php

declare(strict_types=1);

namespace Bluenostrum\Composer\Tests;

use Bluenostrum\Composer\InvalidSettings;
use PHPUnit\Framework\Assert;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

#[CoversClass(InvalidSettings::class)]
final class InvalidSettingsTest extends TestCase
{
    #[TestDox('The message names the file and the fault, then every problem on a line of its own')]
    public function testListsEveryProblem(): void
    {
        $invalid = InvalidSettings::of(
            '/app/composer.json',
            'weakens the PHPStan configuration',
            ['A is wrong.', 'B is wrong.'],
        );

        Assert::assertSame(
            "/app/composer.json weakens the PHPStan configuration:\n- A is wrong.\n- B is wrong.",
            $invalid->getMessage(),
        );
    }
}
