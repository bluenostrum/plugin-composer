<?php

declare(strict_types=1);

namespace Bluenostrum\Composer;

use JsonException;
use RuntimeException;

use function array_values;
use function explode;
use function file_get_contents;
use function implode;
use function is_array;
use function is_file;
use function is_readable;
use function is_string;
use function json_decode;
use function sprintf;
use function str_replace;
use function str_starts_with;
use function trim;

use const JSON_THROW_ON_ERROR;

/**
 * The project a bluenostrum tool plugin runs on: its composer.json at a root, the settings each
 * plugin reads under extra.bluenostrum, the paths every tool leaves alone under
 * extra.bluenostrum.exclude, and the packages Composer installed.
 */
final readonly class Project
{
    /** Where Composer lists the installed packages, relative to the vendor directory. */
    private const string INSTALLED = 'composer/installed.json';

    /** @param array<mixed> $composer */
    private function __construct(
        public string $root,
        private array $composer,
    ) {
    }

    /**
     * The project whose composer.json lies at $root.
     *
     * @throws RuntimeException When composer.json is missing, unreadable, or holds no JSON object.
     */
    public static function at(string $root): self
    {
        $file = $root . '/composer.json';

        if (! is_readable($file)) {
            throw new RuntimeException(
                sprintf('No readable composer.json in %s; run it from the project root.', $root),
            );
        }

        return new self($root, self::decode($file));
    }

    /** @return array<mixed> what extra.bluenostrum holds, or nothing */
    private function bluenostrum(): array
    {
        return $this->map($this->map($this->composer['extra'] ?? null)['bluenostrum'] ?? null);
    }

    /**
     * The whole composer.json, for what a plugin reads beyond its settings.
     *
     * @return array<mixed>
     */
    public function composer(): array
    {
        return $this->composer;
    }

    /**
     * A JSON file's object.
     *
     * @return array<mixed>
     *
     * @throws RuntimeException When the file is unreadable or holds no JSON object.
     */
    private static function decode(string $file): array
    {
        $json = is_readable($file) ? file_get_contents($file) : false;

        if ($json === false) {
            throw new RuntimeException(sprintf('%s is not readable.', $file));
        }

        try {
            $decoded = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $jsonException) {
            throw new RuntimeException(
                sprintf('%s is not valid JSON.', $file),
                $jsonException->getCode(),
                previous: $jsonException,
            );
        }

        if (! is_array($decoded)) {
            throw new RuntimeException(sprintf('%s is not a JSON object.', $file));
        }

        return $decoded;
    }

    /**
     * What extra.bluenostrum.exclude holds, the paths every tool leaves alone, or null when
     * composer.json sets nothing there.
     */
    public function exclude(): mixed
    {
        return $this->bluenostrum()['exclude'] ?? null;
    }

    public function file(): string
    {
        return $this->root . '/composer.json';
    }

    /**
     * The packages Composer installed, each the object vendor/composer/installed.json lists for
     * it, in its order; none when the file is missing, as before the first install.
     *
     * @return list<array<mixed>>
     *
     * @throws RuntimeException When installed.json is unreadable or holds no JSON object.
     */
    public function installed(): array
    {
        $file = sprintf('%s/%s/%s', $this->root, $this->vendor(), self::INSTALLED);

        if (! is_file($file)) {
            return [];
        }

        $packages = $this->map(self::decode($file)['packages'] ?? null);

        $installed = [];

        foreach (array_values($packages) as $package) {
            if (! is_array($package)) {
                continue;
            }

            $installed[] = $package;
        }

        return $installed;
    }

    /** @return array<mixed> the value when it is an array, else none */
    private function map(mixed $value): array
    {
        return is_array($value) ? $value : [];
    }

    /**
     * A path relative to the project root, "./src/", "src/." and "src" alike, or null when it is
     * absolute or climbs out with "..". The root itself is "".
     */
    public static function relative(string $path): string|null
    {
        $path = str_replace('\\', '/', $path);

        if (str_starts_with($path, '/')) {
            return null;
        }

        $segments = [];

        foreach (explode('/', $path) as $segment) {
            if ($segment === '..') {
                return null;
            }

            if ($segment === '' || $segment === '.') {
                continue;
            }

            $segments[] = $segment;
        }

        return implode('/', $segments);
    }

    /**
     * What extra.bluenostrum.$key holds, the settings of one plugin, or null when composer.json
     * sets nothing there.
     */
    public function settings(string $key): mixed
    {
        return $this->bluenostrum()[$key] ?? null;
    }

    /**
     * The vendor directory relative to the root: config.vendor-dir when it names one inside the
     * project, else vendor.
     */
    public function vendor(): string
    {
        return $this->vendorIn($this->map($this->composer['config'] ?? null)['vendor-dir'] ?? null);
    }

    /** The vendor directory config.vendor-dir names when it is one inside the project, else vendor. */
    private function vendorIn(mixed $configured): string
    {
        $relative = is_string($configured) && trim($configured) !== '' ? self::relative($configured) : null;

        return $relative === null || $relative === '' ? 'vendor' : $relative;
    }
}
