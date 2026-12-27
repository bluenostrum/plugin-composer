# bluenostrum/plugin-composer

What every bluenostrum tool plugin shares, so each reads a project the same way and refuses the
same settings with the same words: the project's `composer.json` and installed packages, the
problems of its settings, and the paths every tool leaves alone under `extra.bluenostrum.exclude`.

It is a library for the plugins (`bluenostrum/plugin-phpstan`, `plugin-psalm`, `plugin-phpunit`,
`plugin-rector`, …), not a Composer plugin, and a project never requires it itself.

## Before you adopt it

The package is published under the MIT licence. Its API is shaped by what
the bluenostrum plugins need: a plugin of your own may build on it to read `extra.bluenostrum` and
refuse settings the same way, under semantic versioning. It needs PHP 8.6.1 or later.

## Installation

```bash
composer require bluenostrum/plugin-composer
```

A plugin requires it at run time: Composer loads a plugin's requirements along with it.

## API

| Class | What it gives |
|---|---|
| `Project` | `Project::at($root)`: the project's `composer.json`, refused with a `RuntimeException` naming the file when it is missing, unreadable or no JSON object. `settings($key)` is what `extra.bluenostrum.<key>` holds, `exclude()` what `extra.bluenostrum.exclude` holds, both `null` when unset. `installed()` lists the packages of `<vendor>/composer/installed.json`, none before the first install; `vendor()` is `config.vendor-dir` when it names a directory inside the project, else `vendor`. `Project::relative($path)` normalises a path relative to the root, `null` when it is absolute or climbs out with `..`. `composer()` is the whole file. |
| `Problems` | Collects the problems of a plugin's settings, one line each with its fix, and holds the checks every setting shares: `list()`, `entry()` (an object of known fields), `strings()`, `reason()` and `outside()`. |
| `InvalidSettings` | `InvalidSettings::of($file, $fault, $problems)`: the exception a plugin throws with every problem at once, its message `<file> <fault>:` and one problem per line. |
| `Values` | A value of `composer.json` read leniently, so an entry of an unexpected shape is ignored rather than fatal: `Values::map($value)` is the value when it is an array, else `[]` (`{}` decodes to `[]` too); `Values::string($value)` the value when it is a string, else `null`; `Values::strings($value)` a string as a one-item list, an array's string items in order, else `[]`. |
| `SharedExclusions` | `SharedExclusions::paths($project, $problems)`: the files and directories `extra.bluenostrum.exclude` matches, relative to the root, with every problem added to `$problems`. |

## Paths no tool checks

A path that holds no code to check, such as fixtures, generated files or a test project, goes
once under `extra.bluenostrum.exclude`, which every bluenostrum tool plugin reads, instead of once
per tool; `SharedExclusions` reads it:

```json
"extra": {
    "bluenostrum": {
        "exclude": [
            {
                "paths": ["tests/Fixture", "resources/generated/*.php"],
                "reason": "Fixtures and generated code hold nothing to check."
            }
        ]
    }
}
```

Each exclusion holds `paths`, relative to the root, and the `reason` they hold no code to check.
Only `*` is a wildcard, matching any characters within one path segment, never across `/`; a `?`
or `[` stands for itself. Each plugin takes the matches as its tool needs them.

`SharedExclusions::paths()` adds a problem for:

- An `exclude` that is no list, an exclusion that is no object of `paths` and `reason`, one
  without either or with a field it does not know, and a path or reason that is blank.
- A path that is absolute or climbs out with `..`, is the whole project (`.`), or matches nothing.
- A path that covers a layout directory, `bin`, `public`, `src` or `tests`, one problem each:
  one that is the directory, or matches every file and directory directly inside it, dotfiles
  included (`src/*`, or `src/*.php` when `src` holds PHP files only).
