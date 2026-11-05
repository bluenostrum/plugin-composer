<?php

declare(strict_types=1);

namespace Bluenostrum\Composer\Tests;

use Bluenostrum\Composer\Values;
use PHPUnit\Framework\Assert;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;

use function json_decode;

use const JSON_THROW_ON_ERROR;

#[CoversClass(Values::class)]
final class ValuesTest extends TestCase
{
    /** @return iterable<string, array{mixed}> */
    public static function noArrays(): iterable
    {
        yield 'null' => [null];
        yield 'a string' => ['src'];
        yield 'an integer' => [1];
        yield 'a boolean' => [true];
    }

    /** @return iterable<string, array{mixed}> */
    public static function noStrings(): iterable
    {
        yield 'null' => [null];
        yield 'an integer' => [1];
        yield 'a boolean' => [false];
        yield 'an array' => [['src']];
    }

    #[TestDox('An array is a map as it is, its keys kept')]
    public function testMapKeepsAnArray(): void
    {
        $composer = ['psr-4' => ['App\\' => 'src/'], 3 => 'x'];

        Assert::assertSame($composer, Values::map($composer));
    }

    #[TestDox('An empty JSON object reads as an empty map')]
    public function testMapReadsAnEmptyObject(): void
    {
        Assert::assertSame([], Values::map(json_decode('{}', true, flags: JSON_THROW_ON_ERROR)));
    }

    #[DataProvider('noArrays')]
    #[TestDox('$_dataName is no map: it reads as none')]
    public function testMapReadsAnythingElseAsNone(mixed $value): void
    {
        Assert::assertSame([], Values::map($value));
    }

    #[TestDox('A string is a string as it is, an empty one included')]
    public function testStringKeepsAString(): void
    {
        Assert::assertSame('vendor', Values::string('vendor'));

        Assert::assertSame('', Values::string(''));
    }

    #[DataProvider('noStrings')]
    #[TestDox('$_dataName is no string: it reads as null')]
    public function testStringReadsAnythingElseAsNull(mixed $value): void
    {
        Assert::assertNull(Values::string($value));
    }

    #[TestDox('An array is the list of its string items, in order, every other item left out')]
    public function testStringsKeepsTheStringItems(): void
    {
        Assert::assertSame(['src/', 'lib/'], Values::strings(['a' => 1, 'b' => 'src/', 'c' => null, 'd' => 'lib/']));
    }

    #[TestDox('Anything else is no strings')]
    public function testStringsReadsAnythingElseAsNone(): void
    {
        Assert::assertSame([], Values::strings(null));

        Assert::assertSame([], Values::strings(1));
    }

    #[TestDox('A string is a list of that one string')]
    public function testStringsWrapsAString(): void
    {
        Assert::assertSame(['src/'], Values::strings('src/'));
    }
}
