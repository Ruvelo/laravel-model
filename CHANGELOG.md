# Changelog

All notable changes to this project are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the project uses
[Semantic Versioning](https://semver.org/).

## [Unreleased]

## [1.0.1] - 2026-12-26

### Fixed

- `catch (\Jenssegers\Model\MassAssignmentException $e)` catches what `fill()` throws even when nothing has loaded the old name first. A `catch` never autoloads, so the alias is now defined with the exception class itself.
- README: the package needs `illuminate/contracts` as well as `illuminate/support`. CONTRIBUTING: the tests run on plain PHPUnit, not Testbench.

## [1.0.0] - 2026-12-22

First release: jenssegers/model's API, for Laravel 12 and 13 on PHP 8.3+.

### Added

- jenssegers/model's model: attributes as properties and array keys, `$casts`, `get…Attribute()` and `set…Attribute()` accessors and mutators, `$hidden`, `$visible`, `$appends`, `$fillable`, `$guarded`, `toArray()`, `toJson()`, `hydrate()` and `replicate()`.
- `Jenssegers\Model\Model` and `Jenssegers\Model\MassAssignmentException` keep working; classes extending `Jenssegers\Model\Model` behave as before, and jenssegers/model's test suite runs against them.
- `append()`, and `getAppends()`.
- `Ruvelo\Model\Model`, with Eloquent's newer features: a `casts()` method; `date`, `datetime`, `immutable_date`, `immutable_datetime`, `datetime:format`, `timestamp`, `decimal:N` and enum casts; `Attribute::make()` accessors and mutators; `$dateFormat` and `serializeDate()`.
- Guidelines for Laravel Boost.

### Changed, from jenssegers/model

- Installs on Laravel 13.
- `replicate()` takes an explicitly nullable argument: no deprecation notice on PHP 8.4.
- `fill()` reads `getFillable()` and `getGuarded()`, so overriding them works.
- `Model::unguarded()` reguards even when its callback throws.
- On `Ruvelo\Model\Model`, `toArray()` turns cast collections into arrays, dates into ISO 8601 strings and enums into their values.

### Removed

- Support for PHP before 8.3 and Laravel before 12.

[Unreleased]: https://github.com/Ruvelo/laravel-model/compare/v1.0.1...HEAD
[1.0.1]: https://github.com/Ruvelo/laravel-model/compare/v1.0.0...v1.0.1
[1.0.0]: https://github.com/Ruvelo/laravel-model/releases/tag/v1.0.0
