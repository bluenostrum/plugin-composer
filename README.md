# bluenostrum/plugin-composer

What every bluenostrum tool plugin shares, so each reads a project the same way and refuses the
same settings with the same words: the project's `composer.json` and installed packages, the
problems of its settings, and the paths every tool leaves alone under `extra.bluenostrum.exclude`.

It is a library for the plugins (`bluenostrum/plugin-phpstan`, `plugin-psalm`, `plugin-phpunit`,
`plugin-rector`, …), not a Composer plugin, and a project never requires it itself.

## Before you adopt it

The package is published under the MIT licence. Its API is shaped by what
the bluenostrum plugins need: a plugin of your own may build on it to read `extra.bluenostrum` and
refuse settings the same way, under semantic versioning. It needs PHP 8.6 or later.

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

## extra.bluenostrum.exclude

The paths no bluenostrum tool checks, listed once for all of them:

```json
"extra": {
    "bluenostrum": {
        "exclude": [
            {
                "paths": ["tests/Fixture", "resources/generated/*"],
                "reason": "Fixtures and generated code hold no code to check."
            }
        ]
    }
}
```

Each entry names its `paths`, relative to the root, and the `reason`. Only `*` is a wildcard, matching
within one segment. A path is refused when it is absolute or climbs out with `..`, is the whole
project, matches nothing, or covers a layout directory (`bin`, `public`, `src`, `tests`), by being
it or matching everything directly inside it, dotfiles included. Each plugin takes the matches as
its tool needs them.
