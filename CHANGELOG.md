# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [1.2.0] - 2026-11-20

### Changed

- Requires PHP 8.6 (`^8.6`), up from 8.5.12; CI runs on 8.6.

## [1.1.0] - 2026-11-05

### Added

- `Values`: `map()`, `string()` and `strings()`, a value of `composer.json` read leniently as the shape a plugin expects, else as nothing; the helpers the plugins kept as private copies.

## [1.0.0] - 2026-11-04

### Added

- `Project`: a project's `composer.json` at a root, the settings of a plugin under `extra.bluenostrum.<key>`, the shared `extra.bluenostrum.exclude`, the packages of `<vendor>/composer/installed.json`, the vendor directory, and `relative()`, which normalises a path inside the project.
- `Problems`: the problems of a plugin's settings, one line each with its fix, and the checks every setting shares.
- `InvalidSettings`: the exception carrying every problem at once.
- `SharedExclusions`: `extra.bluenostrum.exclude`, validated and expanded against the root, with the rules and messages the plugins shared as copies.

[Unreleased]: https://github.com/bluenostrum/plugin-composer/compare/1.2.0...HEAD
[1.2.0]: https://github.com/bluenostrum/plugin-composer/compare/1.1.0...1.2.0
[1.1.0]: https://github.com/bluenostrum/plugin-composer/compare/1.0.0...1.1.0
[1.0.0]: https://github.com/bluenostrum/plugin-composer/releases/tag/1.0.0
