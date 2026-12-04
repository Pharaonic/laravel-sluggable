# Changelog

All notable changes to this project will be documented in this file.

## 11.6.0 - Unreleased

### Added

- Laravel Boost resources: a `resources/boost/guidelines/core.blade.php` guideline and a `sluggable-development` skill, installed by `php artisan boost:install` on Laravel 11.45.3 and later (Boost 2 installs both, Boost 1 the guideline only). The docs have an AI Ready section.

### Changed

- Requires Laravel 11.15 or later: `illuminate/contracts`, `illuminate/database`, `illuminate/support` and `illuminate/view` `^11.15` (was `^11.0`). Laravel 11.15 is the first release whose Eloquent `Builder` is generic, which the package's `Builder<static>` types need for static analysis at the lowest dependencies. The code itself is unchanged.

### Compatibility

- Development only: `orchestra/testbench` `^9.2` (was `^9.0`), the first release that runs on Laravel 11.15.

## 11.5.0 - 2026-12-04

### Added

- English and Arabic translations of the package's exception messages under the `sluggable` namespace, published with the `sluggable-translations` and `pharaonic-translations` tags (and with `laravel-sluggable` and `pharaonic`).

### Changed

- Every PHP file declares strict types. Slug options are normalized before use, so a numeric `max_length` such as `'10'` and a scalar separator are still accepted.
- The exception messages follow the application locale.
- `pharaonic/php-slugify` `~8.2.2 || ~8.3.2 || ~8.4.1` (was `~8.2.1 || ~8.3.1 || ~8.4.0`).

### Behavior Changes from 11.4.x

- A slug source that is neither an attribute name nor a callable throws `InvalidArgumentException` with a translated message, instead of PHP's `Error` about calling a non-callable.

### Compatibility

- No public method, option, macro, directive or publish tag changed. Messages in the `en` locale are unchanged.
- Development only: PHPStan runs at level max, the Composer scripts run on the invoking PHP (`@php`), `laravel/pint` `^1.20`, `phpstan/phpstan` `^2.1.1` and `phpunit/phpunit` `^10.5.62 || ^11.5.50` are the floors, and the Laravel 11 framework-tree advisories are ignored for the package's own install. CI runs validation, style, analysis, tests (PHP 8.2 to 8.4, lowest and highest, Ubuntu and Windows), MySQL 8.4, MariaDB 11 and PostgreSQL 16, the security audit and an archive check behind one quality gate.
- Documentation: an upgrade guide, a Concurrent Saves section, translation publishing, and section files numbered in sidebar order.

## 11.4.0 - 2026-11-30

### Added

- `slugWithKey(?string $locale = null)`: the slug prefixed with the model key, with the slug of a translated model read in `$locale` (the current locale when `null`). The `slug_with_key` attribute uses it.

### Behavior Changes from 11.3.x

- `slug_with_key` is the key alone when there is no slug (`"5"`), instead of the key with a trailing dash (`"5-"`).
- On a translated slug, `slug_with_key` uses the current locale's slug only. It no longer falls back to the fallback locale's slug, as `findBySlug()` doesn't.

## 11.3.0 - 2026-11-29

### Added

- Translated slugs: with Laravel Translatable 11.1+, a slug column that is one of the model's translated fields gets one slug per locale, made from the source in that locale and unique within it, on the json, columns and table strategies. Slugs are made in Translatable's `savingTranslations` event, so the trait order doesn't matter.
- An optional `$locale` argument on `findBySlug()`, `findBySlugOrFail()` and the `whereSlug()` scope, for translated slugs: the current locale when `null`, with no fallback.
- A callable source receives the locale as its second argument for a translated slug.

### Compatibility

- Laravel Translatable is suggested, not required. Models without a translated slug behave as before.

## 11.2.0 - 2026-10-27

### Added

- Repeatable model-level `Pharaonic\Laravel\Sluggable\Attributes\Slug` attributes, using the existing slug engine and options.
- Independent attribute slug targets, each with a single source column.
- Method → attributes → property configuration priority, per-class declaration caching, and clear validation for invalid or duplicate attribute definitions.

### Compatibility

- Attributes require PHP 8.0; existing PHP and Laravel requirements are unchanged.
- Existing method, property and callable source APIs remain supported.
- Class attributes are read only from the concrete model, without implicit inheritance.

## 11.1.0 - 2026-10-07

### Compatibility

- Added support for Laravel 11.x (`illuminate/*` ^11.0) on PHP 8.2, 8.3 and 8.4.
- Requires `pharaonic/php-slugify` 8.2.1+ (PHP 8.2), 8.3.1+ (PHP 8.3) or 8.4.0+ (PHP 8.4).
- Tested with PHPUnit 10.5 and 11.
- Same features and behavior as 10.0.0.

## 10.0.0 - 2026-10-07

### Compatibility

- Added support for Laravel 10.x (`illuminate/*` ^10.0) on PHP 8.1, 8.2 and 8.3.
- Requires `pharaonic/php-slugify` 8.1.2+ (PHP 8.1), 8.2.1+ (PHP 8.2) or 8.3.1+ (PHP 8.3).
- Same features and behavior as 9.0.0.

## 9.0.0 - 2026-10-07

### Compatibility

- Added support for Laravel 9.x (`illuminate/*` ^9.33) on PHP 8.0, 8.1 and 8.2.
- Requires `pharaonic/php-slugify` 8.0.4+ (PHP 8.0), 8.1.2+ (PHP 8.1) or 8.2.1+ (PHP 8.2).
- Requires Laravel 9.33 or newer, the first 9.x release that requires a `nesbot/carbon` compatible with PHP 8.2.
- Same features and behavior as 8.0.0.

## 8.0.0 - 2026-10-07

### Compatibility

- Added support for Laravel 8.x (`illuminate/*` ^8.75) on PHP 8.0 and 8.1.
- Requires `pharaonic/php-slugify` 8.0.4+ (PHP 8.0) or 8.1.2+ (PHP 8.1), which allow the `voku/portable-ascii` 1.x that Laravel 8 requires.
- Same features and behavior as 7.0.0.

## 7.0.0 - 2026-10-07

### Compatibility

- Added support for Laravel 7.x (`illuminate/*` ^7.30) on PHP 8.0.
- Requires `pharaonic/php-slugify` `~8.0.4`, the first 8.0.x release compatible with the `voku/portable-ascii` 1.x that Laravel 7 requires.
- Same features and behavior as 6.0.0.

## 6.0.0 - 2026-10-07

### Added

- `sluggable()` method for any number of slug columns per model, one source each.
- Callable sources (`fn ($model) => ...`) for relations, accessors and computed values.
- Per-slug options: `source`, `separator`, `unique`, `on_update`, `include_trashed`, `max_length`.
- `include_trashed` and `max_length` configuration options.
- `$table->sluggable($column = 'slug')` accepts the target column name.

### Changed

- `sluggable()` takes precedence over the `$sluggable` property; the two are never merged.
- Unique slugs are resolved with a single query per column and continue from the highest suffix (`hello`, `hello-2`, `hello-3`, ...). LIKE wildcards in slugs are escaped.
- Unique suffixes respect `max_length`.
- `on_update` now defaults to `false`: an existing slug is kept when its source changes.
- A slug is generated on create only when its column is empty; a manually assigned slug is never overwritten.
- `$table->sluggable()` creates a nullable, unique string column.
- Slugs are generated by `pharaonic/php-slugify` 8.0.
- Slug columns are added to `$fillable` only when the model uses a fillable list.
- A model using the trait without any slug configuration no longer throws.

### Removed

- `AboutCommand` registration (not available in Laravel 6).
- PHP CS Fixer in favor of Laravel Pint.

### Compatibility

- Added support for Laravel 6.x on PHP 8.0.
- Requires `pharaonic/php-slugify` `~8.0.3`.
