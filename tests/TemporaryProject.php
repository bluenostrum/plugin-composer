<?php

declare(strict_types=1);

namespace Bluenostrum\Composer\Tests;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use RuntimeException;
use SplFileInfo;

use function bin2hex;
use function chmod;
use function dirname;
use function file_put_contents;
use function is_dir;
use function json_encode;
use function mkdir;
use function random_bytes;
use function realpath;
use function rmdir;
use function sprintf;
use function sys_get_temp_dir;
use function unlink;

use const JSON_THROW_ON_ERROR;
use const JSON_UNESCAPED_SLASHES;

/** A throwaway project directory for the tests, removed with the object. */
final readonly class TemporaryProject
{
    public string $root;

    public function __construct()
    {
        $directory = sprintf('%s/plugin-composer-project-%s', sys_get_temp_dir(), bin2hex(random_bytes(8)));

        mkdir($directory);

        $root = realpath($directory);

        if ($root === false) {
            throw new RuntimeException(sprintf('Could not resolve %s.', $directory));
        }

        $this->root = $root;
    }

    public function __destruct()
    {
        $entries = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($this->root, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );

        foreach ($entries as $entry) {
            if (! $entry instanceof SplFileInfo) {
                continue;
            }

            if ($entry->isDir() && ! $entry->isLink()) {
                rmdir($entry->getPathname());

                continue;
            }

            chmod($entry->getPathname(), 0o644);

            unlink($entry->getPathname());
        }

        rmdir($this->root);
    }

    /** @param array<string, mixed> $composer */
    public function composer(array $composer): void
    {
        $this->write('composer.json', json_encode($composer, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES));
    }

    /** Writes composer.json with the paths every tool leaves alone under extra.bluenostrum.exclude. */
    public function exclude(mixed $exclude): void
    {
        $this->composer(['extra' => ['bluenostrum' => ['exclude' => $exclude]]]);
    }

    /**
     * Writes $vendor/composer/installed.json listing the packages, as Composer 2 does.
     *
     * @param list<mixed> $packages
     */
    public function installed(array $packages, string $vendor = 'vendor'): void
    {
        $this->write(
            $vendor . '/composer/installed.json',
            json_encode(['packages' => $packages], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES),
        );
    }

    public function write(string $file, string $content = '<?php'): void
    {
        $path = $this->root . '/' . $file;

        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), recursive: true);
        }

        file_put_contents($path, $content);
    }
}
