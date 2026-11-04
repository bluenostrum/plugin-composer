<?php

declare(strict_types=1);

namespace Bluenostrum\Composer\Tests;

use Bluenostrum\Composer\Problems;
use PHPUnit\Framework\Assert;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

#[CoversClass(Problems::class)]
final class ProblemsTest extends TestCase
{
    #[TestDox('An entry is checked for being an object of known fields, named in a sentence')]
    public function testChecksAnEntry(): void
    {
        $problems = new Problems();

        Assert::assertSame(
            [null, null, ['class' => 'A', 'tags' => []], ['x' => 1]],
            [
                $problems->entry('a[0]', 'A', ['class']),
                $problems->entry('a[1]', ['A'], ['class', 'arguments']),
                $problems->entry('a[2]', ['class' => 'A', 'tags' => []], ['class', 'arguments', 'tags'], 'a service'),
                $problems->entry('a[3]', ['x' => 1], [], 'nothing'),
            ],
        );

        Assert::assertSame(
            [
                'a[0] must be an object of class.',
                'a[1] must be an object of class and arguments.',
                'a[3].x is no setting: nothing holds .',
            ],
            $problems->all(),
        );
    }

    #[TestDox('An entry with unknown fields is kept, with a problem for each field naming what an entry holds')]
    public function testNamesTheUnknownFieldsOfAnEntry(): void
    {
        $problems = new Problems();

        $problems->entry('a[0]', ['class' => 'A', 'tag' => 'x', 'why' => 'y'], ['class', 'arguments', 'tags']);

        Assert::assertSame(
            [
                'a[0].tag is no setting: an entry holds class, arguments and tags.',
                'a[0].why is no setting: an entry holds class, arguments and tags.',
            ],
            $problems->all(),
        );
    }

    #[TestDox('A list setting is its entries, nothing when unset, and refused with what it must be otherwise')]
    public function testReadsAList(): void
    {
        $problems = new Problems();

        Assert::assertSame(
            [[], ['a', 'b'], [], []],
            [
                $problems->list('x', null),
                $problems->list('x', ['a', 'b']),
                $problems->list('y', ['a' => 'b']),
                $problems->list('z', 'a', 'a list of rules'),
            ],
        );

        Assert::assertSame(['y must be a list.', 'z must be a list of rules.'], $problems->all());
    }

    #[TestDox('A list of strings is its strings, nothing when unset and optional, and refused otherwise')]
    public function testReadsStrings(): void
    {
        $problems = new Problems();

        Assert::assertSame(
            [[], ['src', 'tests'], [], [], [], [], []],
            [
                $problems->strings('a', 'paths', null, 'path'),
                $problems->strings('a', 'paths', ['src', 'tests'], 'path', required: true),
                $problems->strings('b', 'paths', null, 'path', required: true),
                $problems->strings('c', 'paths', [], 'path'),
                $problems->strings('d', 'paths', ['a' => 'src'], 'path'),
                $problems->strings('e', 'paths', ['src', ' '], 'path'),
                $problems->strings('f', 'rules', [1], 'rule', 'class names'),
            ],
        );

        Assert::assertSame(
            [
                'b.paths must list at least one path.',
                'c.paths must list at least one path.',
                'd.paths must list at least one path.',
                'e.paths must hold paths only.',
                'f.rules must hold class names only.',
            ],
            $problems->all(),
        );
    }

    #[TestDox('A path outside the project is recorded with the fix')]
    public function testRecordsAPathOutsideTheProject(): void
    {
        $problems = new Problems();

        $problems->outside('x.paths', '../src');

        $problems->add('Another.');

        Assert::assertSame(
            [
                'x.paths holds "../src", which is no path inside the project: name one relative to the root,'
                . ' without "..".',
                'Another.',
            ],
            $problems->all(),
        );
    }

    #[TestDox('A reason must be a string that is not blank')]
    public function testRequiresAReason(): void
    {
        $problems = new Problems();

        $problems->reason('a[0]', 'Fixtures.', 'the paths hold no code to check', 'exclusion');

        $problems->reason('a[1]', ' ', 'the paths hold no code to check', 'exclusion');

        $problems->reason('a[2]', null, 'the error cannot be fixed', 'ignore');

        Assert::assertSame(
            [
                'a[1].reason must say why the paths hold no code to check: no exclusion goes without one.',
                'a[2].reason must say why the error cannot be fixed: no ignore goes without one.',
            ],
            $problems->all(),
        );
    }
}
