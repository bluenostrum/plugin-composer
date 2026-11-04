<?php

declare(strict_types=1);

namespace Bluenostrum\Composer\Tests;

use Bluenostrum\Composer\Project;
use JsonException;
use PHPUnit\Framework\Assert;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\TestDox;
use PHPUnit\Framework\TestCase;
use RuntimeException;

use function chmod;
use function sprintf;

#[CoversClass(Project::class)]
final class ProjectTest extends TestCase
{
    /** Asserts that reading the installed packages is refused with exactly this message. */
    private function assertInstalledRefused(TemporaryProject $project, string $message): void
    {
        try {
            Project::at($project->root)->installed();

            Assert::fail('No exception was thrown.');
        } catch (RuntimeException $runtimeException) {
            Assert::assertSame($message, $runtimeException->getMessage());
        }
    }

    /** @return iterable<string, array{string, string|null}> */
    public static function providePaths(): iterable
    {
        yield 'plain' => ['src', 'src'];

        yield 'dot prefix and trailing slash' => ['./src/', 'src'];

        yield 'dot segment inside' => ['src/./Legacy', 'src/Legacy'];

        yield 'backslashes' => ['src\\Legacy', 'src/Legacy'];

        yield 'the root' => ['.', ''];

        yield 'absolute' => ['/tmp/src', null];

        yield 'climbing out' => ['src/../..', null];
    }

    /** @return iterable<string, array{mixed, string}> */
    public static function provideVendorDirectories(): iterable
    {
        yield 'unset' => [null, 'vendor'];

        yield 'a directory inside the project' => ['./lib/vendor/', 'lib/vendor'];

        yield 'blank' => [' ', 'vendor'];

        yield 'no string' => [['lib'], 'vendor'];

        yield 'the root' => ['.', 'vendor'];

        yield 'outside the project' => ['../vendor', 'vendor'];
    }

    #[TestDox('A project before its first install has no installed packages')]
    public function testHasNoInstalledPackagesBeforeAnInstall(): void
    {
        $project = new TemporaryProject();

        $project->composer([]);

        Assert::assertSame([], Project::at($project->root)->installed());

        $project->write('vendor/composer/installed.json', '{"packages": "none"}');

        Assert::assertSame([], Project::at($project->root)->installed());
    }

    #[TestDox('The installed packages are the objects installed.json lists, in its order')]
    public function testReadsTheInstalledPackages(): void
    {
        $project = new TemporaryProject();

        $project->composer([]);

        $project->installed([['name' => 'acme/a'], 'acme/broken', ['name' => 'acme/b', 'extra' => []]]);

        Assert::assertSame(
            [['name' => 'acme/a'], ['name' => 'acme/b', 'extra' => []]],
            Project::at($project->root)->installed(),
        );
    }

    #[TestDox('The installed packages are read from the vendor directory composer.json configures')]
    public function testReadsTheInstalledPackagesFromTheConfiguredVendorDirectory(): void
    {
        $project = new TemporaryProject();

        $project->composer(['config' => ['vendor-dir' => 'lib']]);

        $project->installed([['name' => 'acme/vendor']]);

        $project->installed([['name' => 'acme/lib']], 'lib');

        Assert::assertSame([['name' => 'acme/lib']], Project::at($project->root)->installed());
    }

    #[TestDox('The settings of a plugin and the shared exclusions are what extra.bluenostrum holds, or null')]
    public function testReadsTheSettings(): void
    {
        $project = new TemporaryProject();

        $exclude = [['paths' => ['fixtures'], 'reason' => 'R.']];

        $project->composer(['extra' => ['bluenostrum' => ['exclude' => $exclude, 'phpstan' => ['paths' => ['bin']]]]]);

        $read = Project::at($project->root);

        Assert::assertSame(
            [$exclude, ['paths' => ['bin']], null, $project->root . '/composer.json', $project->root],
            [$read->exclude(), $read->settings('phpstan'), $read->settings('psalm'), $read->file(), $read->root],
        );

        $project->composer(['extra' => ['bluenostrum' => 'none']]);

        $unset = Project::at($project->root);

        Assert::assertSame([null, null], [$unset->exclude(), $unset->settings('phpstan')]);

        $project->composer(['name' => 'acme/app']);

        Assert::assertSame(
            [null, ['name' => 'acme/app']],
            [Project::at($project->root)->exclude(), Project::at($project->root)->composer()],
        );
    }

    #[TestDox('An installed.json that is unreadable, not valid JSON or not a JSON object is refused, naming it')]
    public function testRefusesABrokenInstalledJson(): void
    {
        $project = new TemporaryProject();

        $project->composer([]);

        $file = $project->root . '/vendor/composer/installed.json';

        $project->write('vendor/composer/installed.json', '{');

        $this->assertInstalledRefused($project, $file . ' is not valid JSON.');

        $project->write('vendor/composer/installed.json', '"text"');

        $this->assertInstalledRefused($project, $file . ' is not a JSON object.');

        chmod($file, 0o000);

        $this->assertInstalledRefused($project, $file . ' is not readable.');
    }

    #[TestDox('A composer.json that is not valid JSON is refused, naming the file and keeping the cause')]
    public function testRefusesInvalidJson(): void
    {
        $project = new TemporaryProject();

        $project->write('composer.json', '{');

        try {
            Project::at($project->root);

            Assert::fail('No exception was thrown.');
        } catch (RuntimeException $runtimeException) {
            Assert::assertSame(
                sprintf('%s/composer.json is not valid JSON.', $project->root),
                $runtimeException->getMessage(),
            );

            Assert::assertInstanceOf(JsonException::class, $runtimeException->getPrevious());
        }
    }

    #[TestDox('A composer.json that is not a JSON object is refused')]
    public function testRefusesNonObjectJson(): void
    {
        $project = new TemporaryProject();

        $project->write('composer.json', '"text"');

        $this->expectException(RuntimeException::class);

        $this->expectExceptionMessageIsOrContains(sprintf('%s/composer.json is not a JSON object.', $project->root));

        Project::at($project->root);
    }

    #[DataProvider('providePaths')]
    #[TestDox('relative() normalises a path under the root and refuses one outside it: $_dataName')]
    public function testRelativeNormalisesPaths(string $path, string|null $relative): void
    {
        Assert::assertSame($relative, Project::relative($path));
    }

    #[TestDox('A project without a readable composer.json is refused')]
    public function testRequiresAComposerJson(): void
    {
        $project = new TemporaryProject();

        $this->expectException(RuntimeException::class);

        $this->expectExceptionMessageIsOrContains(sprintf(
            'No readable composer.json in %s; run it from the project root.',
            $project->root,
        ));

        Project::at($project->root);
    }

    #[DataProvider('provideVendorDirectories')]
    #[TestDox('The vendor directory is config.vendor-dir inside the project, else vendor: $_dataName')]
    public function testResolvesTheVendorDirectory(mixed $configured, string $vendor): void
    {
        $project = new TemporaryProject();

        $project->composer(['config' => ['vendor-dir' => $configured]]);

        Assert::assertSame($vendor, Project::at($project->root)->vendor());
    }
}
