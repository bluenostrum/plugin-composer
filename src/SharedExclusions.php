<?php

declare(strict_types=1);

namespace Bluenostrum\Composer;

use function addcslashes;
use function array_all;
use function array_diff;
use function array_keys;
use function array_map;
use function glob;
use function in_array;
use function is_dir;
use function scandir;
use function sprintf;
use function strlen;
use function substr;

/**
 * The paths a project lists under extra.bluenostrum.exclude, once for every bluenostrum tool, as
 * holding no code to check: each entry the paths and the reason, a path relative to the root and
 * its * matching within one segment. A path outside the project, matching nothing, or covering the
 * root or a layout directory is refused. Each plugin decides how its tool takes the matches.
 */
final readonly class SharedExclusions
{
    /** The key, under extra.bluenostrum, of the paths every tool leaves alone. */
    public const string KEY = 'exclude';

    private const string AT = 'extra.bluenostrum.' . self::KEY;

    /** The layout directories, which hold code to check: never excluded whole, in this order. */
    private const array LAYOUT = ['bin', 'public', 'src', 'tests'];

    private function __construct(
        private Project $project,
        private Problems $problems,
    ) {
    }

    /**
     * Whether $matched covers the layout $directory: the directory itself, or every file and
     * directory directly inside it, dotfiles included, when it holds any.
     *
     * @param list<string> $matched
     */
    private function covers(string $directory, array $matched): bool
    {
        if (in_array($directory, $matched, true)) {
            return true;
        }

        $path = $this->project->root . '/' . $directory;

        $entries = is_dir($path) ? scandir($path) : false;

        $inside = array_diff($entries === false ? [] : $entries, ['.', '..']);

        return $inside !== [] && array_all(
            $inside,
            static fn (string $entry): bool => in_array($directory . '/' . $entry, $matched, true),
        );
    }

    /**
     * What a path matches, relative to the root, in glob() order; none, with a problem, when it
     * lies outside the project, matches nothing, or covers the root or a layout directory.
     *
     * @return list<string>
     */
    private function matched(string $at, string $path): array
    {
        $relative = Project::relative($path);

        if ($relative === null) {
            $this->problems->outside($at, $path);

            return [];
        }

        $root = $this->project->root . '/';

        $matches = glob(addcslashes($root, '*?[') . addcslashes($relative, '?['));

        $matched = array_map(
            static fn (string $match): string => substr($match, strlen($root)),
            $matches === false ? [] : $matches,
        );

        $problems = $this->unexcludable($relative, $matched);

        foreach ($problems as $problem) {
            $this->problems->add(sprintf('%s holds "%s", which %s.', $at, $path, $problem));
        }

        return $problems === [] ? $matched : [];
    }

    /** @return list<string> */
    private function parse(mixed $value): array
    {
        $paths = [];

        $entries = $this->problems->list(self::AT, $value, 'a list of exclusions, each an object of paths and reason');

        foreach (array_keys($entries) as $index) {
            $at = sprintf('%s[%d]', self::AT, $index);

            $entry = $this->problems->entry($at, $entries[$index], ['paths', 'reason'], 'an exclusion');

            if ($entry === null) {
                continue;
            }

            foreach ($this->problems->strings($at, 'paths', $entry['paths'] ?? null, 'path', required: true) as $path) {
                $paths = [...$paths, ...$this->matched($at . '.paths', $path)];
            }

            $this->problems->reason($at, $entry['reason'] ?? null, 'the paths hold no code to check', 'exclusion');
        }

        return $paths;
    }

    /**
     * The files and directories the project's extra.bluenostrum.exclude matches, relative to the
     * root, with every problem added to $problems.
     *
     * @return list<string>
     */
    public static function paths(Project $project, Problems $problems): array
    {
        return new self($project, $problems)->parse($project->exclude());
    }

    /**
     * Why a path, $relative to the root and matching $matched, is no path to exclude: the whole
     * project, matching nothing, or covering layout directories, one each; none when it is one.
     *
     * @param list<string> $matched
     *
     * @return list<string>
     */
    private function unexcludable(string $relative, array $matched): array
    {
        if ($relative === '') {
            return ['is the whole project: name the files or directories in it that hold no code to check'];
        }

        if ($matched === []) {
            return ['matches nothing'];
        }

        $problems = [];

        foreach (self::LAYOUT as $directory) {
            if (! $this->covers($directory, $matched)) {
                continue;
            }

            $problems[] = sprintf(
                'covers all of %s/: name the files or directories inside it that hold no code to check',
                $directory,
            );
        }

        return $problems;
    }
}
