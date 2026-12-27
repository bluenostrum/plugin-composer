# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Changed

- The repository develops against the bluenostrum plugins' latest releases. `main` is aliased as `2.x-dev`, so the plugins, which require plugin-composer `^2.0`, resolve against it.

## [2.0.1] - 2026-12-27

### Changed

- The repository develops against the bluenostrum plugins' public releases.

### Security

- Requires PHP 8.6.1 (`^8.6.1`), up from `^8.6`, so the package no longer installs on PHP 8.6.0, whose security vulnerabilities 8.6.1 fixes.

## [2.0.0] - 2026-12-17

### Added

- The package metadata names its homepage, issue tracker, source and security policy, and keywords for Packagist search.

### Changed

- Released publicly on Packagist under the MIT licence; it was proprietary.
- Every dependency installs from Packagist: the bluenostrum.com Composer repository is gone, and CI needs no private access token.

## [1.2.1] - 2026-12-11

### Changed

- Develops against the bluenostrum plugins' PHP 8.6 releases: `plugin-captainhook` `^2.4.0`, `plugin-dependency-analyser` `^2.3.0`, `plugin-infection` `^2.1.0`, `plugin-phpcs` `^2.2.0`, `plugin-phpstan` `^2.6.0`, `plugin-phpunit` `^1.3.0` and `plugin-rector` `^2.3.1`; the runtime requirements are unchanged.
- CI runs on `actions/checkout` v7 and `actions/cache` v6.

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

[Unreleased]: https://github.com/bluenostrum/plugin-composer/compare/2.0.1...HEAD
[2.0.1]: https://github.com/bluenostrum/plugin-composer/compare/2.0.0...2.0.1
[2.0.0]: https://github.com/bluenostrum/plugin-composer/compare/1.2.1...2.0.0
[1.2.1]: https://github.com/bluenostrum/plugin-composer/compare/1.2.0...1.2.1
[1.2.0]: https://github.com/bluenostrum/plugin-composer/compare/1.1.0...1.2.0
[1.1.0]: https://github.com/bluenostrum/plugin-composer/compare/1.0.0...1.1.0
[1.0.0]: https://github.com/bluenostrum/plugin-composer/releases/tag/1.0.0
