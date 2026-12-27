# AGENTS.md

This file provides guidance to AI coding agents when working with code in this repository.

## Overview

This is the library every bluenostrum tool plugin shares (`bluenostrum/plugin-composer`): the project's `composer.json` and installed packages, the problems of a plugin's settings, the exception carrying them, and the paths every tool leaves alone under `extra.bluenostrum.exclude`. A plugin requires it at run time; a project never does. `README.md` documents the API. A change to a message changes what every plugin prints: the plugins' tests assert whole messages, so release it as a change to their output.

## Commands

Every tool runs as a Composer command a sibling bluenostrum plugin provides, each owning its whole command line (no path or option narrows a run): `phpstan`, `psalm`, `phpunit`, `phpcs` (`--fix` runs phpcbf), `rector` (`--fix` rewrites), `fix` (rector then phpcs, both fixing), `lint`, `deps`, `coverage`, `infection` (whole tree, CI, 100% MSI; `--diff` the files changed against `origin/main`). Also `composer audit`, `composer validate --strict`, `composer normalize --dry-run`. A scoped run by hand goes to the tool itself on the configuration the commands write under `var/`: `vendor/bin/phpstan analyse -c var/phpstan.neon src`, `vendor/bin/psalm -c var/psalm.xml src`, `vendor/bin/phpunit -c var/phpunit.xml tests/ProjectTest.php`, `vendor/bin/phpcbf --standard=var/phpcs.xml.dist src`.

The plugins require this package and this package require-devs the plugins, so `extra.branch-alias` maps `dev-main` to `2.x-dev`: the root package then satisfies their `^2.0`. Move the alias with each major.

| Command | Runs | Use |
|---|---|---|
| `composer install` | The dependencies, then the git hooks | Fresh checkout or worktree, before any pipeline |
| `composer verify` | `doctor`, then every tool in parallel; prints only failed logs and a summary line (`VERIFY_VERBOSE=1` for all) | An answer without a stamp |
| `composer pre-commit` | `verify`, skipped when the tree is unchanged since its last pass | Once before committing; the commit hook trusts its stamp |
| `composer pre-push` | `verify`, same stamp rule under its own stamp | Push hook |
| `composer ci` | Every tool serially, then full Infection | CI (`.github/workflows/test.yml`) |

### Validation Loop

Iterate with scoped runs of the tools, then run `composer pre-commit` once. Every step passes with zero errors.

## Architecture

- `src/Project.php` — The project's `composer.json` at a root: `settings($key)` (`extra.bluenostrum.<key>`), `exclude()`, `installed()` (the objects `<vendor>/composer/installed.json` lists, none without the file), `vendor()` (`config.vendor-dir` inside the project, else `vendor`), `composer()`, and `relative()`, which normalises a path or refuses one that is absolute or climbs with `..`. A missing composer.json, and an unreadable, invalid or non-object JSON file, are refused with a `RuntimeException` naming the file.
- `src/Problems.php` — Collects problems, one line each with its fix, and the checks every setting shares: lists, entries with known fields, lists of non-blank strings, reasons, paths outside the project.
- `src/InvalidSettings.php` — The exception a plugin throws with every problem: `<file> <fault>:` then one problem per line.
- `src/SharedExclusions.php` — Validates `extra.bluenostrum.exclude`: a list of objects of `paths` and `reason`; each path normalised by `Project::relative()`, expanded with `glob()` against the root (only `*` a wildcard: `?` and `[` escaped in the path, `*`, `?` and `[` in the root), refused when it is outside the project, the whole project, matches nothing, or covers a layout directory (`bin`, `public`, `src`, `tests`, in that order) by being it or matching every entry `scandir()` lists directly inside it, one problem per directory. Returns the matches relative to the root; the plugin takes them as its tool needs.
- `src/Values.php` — `map()`, `string()` and `strings()`: a value of `composer.json` read leniently as the shape a plugin expects, else as nothing, for the plugins to share instead of keeping copies.
- `tests/` — One test per class, each asserting whole messages; `tests/TemporaryProject.php` lays a throwaway project out.

## Development Standards

- `declare(strict_types=1)` everywhere, final classes, Psalm level 1 and PHPStan level max with the shared bluenostrum rules, PHP_CodeSniffer on the Bluenostrum standard, 100% mutation score.
- A test asserts a message whole, not a fragment of it.
- Conventional Commits; no AI attribution lines.
