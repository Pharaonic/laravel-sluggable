# Changelog

All notable changes to this project will be documented in this file.

## 13.3.0 - Unreleased

### Added

- `slugWithKey(?string $locale = null)`: the slug prefixed with the model key, with the slug of a translated model read in `$locale` (the current locale when `null`). The `slug_with_key` attribute uses it.

### Behavior Changes from 13.2.x

- `slug_with_key` is the key alone when there is no slug (`"5"`), instead of the key with a trailing dash (`"5-"`).
- On a translated slug, `slug_with_key` uses the current locale's slug only. It no longer falls back to the fallback locale's slug, as `findBySlug()` doesn't.

## 13.2.0 - 2026-11-29

### Added

- Translated slugs: with Laravel Translatable 13.1+, a slug column that is one of the model's translated fields gets one slug per locale, made from the source in that locale and unique within it, on the json, columns and table strategies. Slugs are made in Translatable's `savingTranslations` event, so the trait order doesn't matter.
- An optional `$locale` argument on `findBySlug()`, `findBySlugOrFail()` and the `whereSlug()` scope, for translated slugs: the current locale when `null`, with no fallback.
- A callable source receives the locale as its second argument for a translated slug.

### Compatibility

- Laravel Translatable is suggested, not required. Models without a translated slug behave as before.

## 13.1.0 - 2026-10-27

### Added

- Repeatable model-level `Pharaonic\Laravel\Sluggable\Attributes\Slug` attributes, using the existing slug engine and options.
- Independent attribute slug targets, each with a single source column.
- Method → attributes → property configuration priority, per-class declaration caching, and clear validation for invalid or duplicate attribute definitions.

### Compatibility

- Attributes require PHP 8.0; existing PHP and Laravel requirements are unchanged.
- Existing method, property and callable source APIs remain supported.
- Class attributes are read only from the concrete model, without implicit inheritance.

## 13.0.0 - 2026-10-07

### Compatibility

- Added support for Laravel 13.x (`illuminate/*` ^13.0) on PHP 8.3, 8.4 and 8.5.
- Dropped PHP 8.2, which Laravel 13 no longer supports.
- Requires `pharaonic/php-slugify` 8.3.1+ (PHP 8.3), 8.4.0+ (PHP 8.4) or 8.5.0+ (PHP 8.5).
- Tested with PHPUnit 12.5 and 13.
- Same features and behavior as 12.1.0.

## 12.1.0 - 2026-10-07

### Compatibility

- Added support for Laravel 12.x (`illuminate/*` ^12.0) on PHP 8.2, 8.3, 8.4 and 8.5.
- Requires `pharaonic/php-slugify` 8.2.1+ (PHP 8.2), 8.3.1+ (PHP 8.3), 8.4.0+ (PHP 8.4) or 8.5.0+ (PHP 8.5).
- Tested with PHPUnit 11.5 and 12.
- Same features and behavior as 11.1.0.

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
