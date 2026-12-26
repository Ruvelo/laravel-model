# Contributing to Laravel Model

Thanks for helping! Bug reports, docs fixes and features are all welcome.

## Before you start

- **A model behaving differently from jenssegers/model or Eloquent:** [open an issue](https://github.com/Ruvelo/laravel-model/issues/new) with the class (its casts and accessors), what you set, what you got, and your Laravel version.
- **Features:** open an issue first if it's more than a small change, so we can agree on the shape before you spend time on it.
- **Security issues:** don't open an issue. See [SECURITY.md](https://github.com/Ruvelo/.github/blob/main/SECURITY.md).

## Setup

You need PHP 8.3+ and Composer.

```bash
git clone https://github.com/<you>/laravel-model && cd laravel-model
composer install
composer check
```

`composer check` runs exactly what CI runs:

| Command | What it does |
|---|---|
| `composer test` | PHPUnit (plain, no Laravel app needed) |
| `composer lint` | Code style check (Laravel Pint) |
| `composer format` | Fix code style |
| `composer analyse` | Static analysis (PHPStan level 8) |

## Making a change

1. Branch from `main`.
2. Write a test that fails without your change, in `tests/ModelTest.php`. Leave `tests/LegacyModelTest.php` as it is: it's jenssegers/model's own suite, and it's what proves classes extending `Jenssegers\Model\Model` still behave as they did.
3. Keep jenssegers/model's API working: its method names and signatures (untyped where it had no types, so subclasses keep compiling) and its class names. New behaviour goes on `Ruvelo\Model\Model` only, behind `keepsLegacyBehaviour()`. If a change alters what a model returns, add it to the table in the README.
4. Run `composer format` and `composer check`.
5. Add a line under **Unreleased** in [CHANGELOG.md](CHANGELOG.md).
6. Open the pull request.

## Where things live

| Path | What |
|---|---|
| `src/Model.php` | The model |
| `src/MassAssignmentException.php` | Thrown by `fill()` on a totally guarded model |
| `legacy/` | jenssegers/model's class names: `Model` keeps its behaviour |
| `tests/LegacyModelTest.php` | jenssegers/model's test suite |
