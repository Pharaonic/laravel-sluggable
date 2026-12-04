# Maintaining This Package

This file records package-specific maintainer facts that are safe to keep in the public repository.

## Purpose

Automatic, unique slugs for Eloquent models: a `Sluggable` trait configured by a `$sluggable` property, a `sluggable()` method or repeatable `#[Slug]` attributes, a `$table->sluggable()` migration macro and an `@slug` Blade directive.

## Supported Laravel lines

`6.x` (Laravel 6, PHP 8.0) through `13.x` (Laravel 13). Every line carries the same package code; only constraints, tooling and docs conventions differ. `develop` follows the newest line.

## Core library

Slug text comes from `pharaonic/php-slugify`, one `~8.N.p` per supported PHP minor, each the latest patch of that library line. Transliteration and Unicode fixes land in php-slugify first.

## Public API invariants

Configuration keys (`pharaonic.sluggable.*`), publish tags, and registered Blade, Artisan, macro, and validation names are public API.

- The `Pharaonic\Laravel\Sluggable\Sluggable` trait, its public methods (`findBySlug()`, `findBySlugOrFail()`, `whereSlug()`, `slugWithKey()`, `slug_with_key`) and the `Pharaonic\Laravel\Sluggable\Attributes\Slug` attribute.
- The `sluggable` Blueprint macro and the `@slug` Blade directive.
- Publish tags `pharaonic`, `laravel-sluggable`, `pharaonic-config`, `sluggable-config`, `pharaonic-translations`, `sluggable-translations`; translation keys under `sluggable::messages`.
- Configuration priority: `sluggable()` method, then `#[Slug]` attributes, then `$sluggable`; never merged.

## Package-specific constraints

- Uniqueness is chosen with one query before the insert. The unique index from `$table->sluggable()` is the guarantee under concurrent saves; the package does not retry a rejected insert, and translated slugs cannot have an index. Both limits are documented.
- `pharaonic/laravel-translatable` (`^11.1` on 11.x) is a `require-dev` and `suggest` dependency only. Translatable methods are called by name, so the package never requires it.
- The protected trait helpers are internal; they become methods of every consuming model, so keep their names specific.
- On `11.x`, `illuminate/*` start at `^11.15`, the first Laravel 11 release with a generic Eloquent `Builder`, so PHPStan at the lowest dependencies accepts the `Builder<static>` types.
- From `10.x` on, the package ships Laravel Boost resources: `resources/boost/guidelines/core.blade.php` and `resources/boost/skills/sluggable-development/SKILL.md`, checked by `tests/Unit/BoostResourcesTest.php`. They describe only public API, stay the same on every line from `10.x` except the guideline's note on which Boost installs the skill and the skill's Laravel Translatable version, and change with the API. The guideline is a Blade file: the `@slug` directive appears only inside `@verbatim`, or Boost would compile it. The lines below `10.x` have none, because Boost needs Laravel 10.

## Branch notes

This line still runs PHPUnit; its move to Pest is a separate migration, not part of a fix or port. Laravel 6 stays on PHPUnit because Pest cannot install there. Fixes go on the oldest affected line and are ported to every later line and `develop`.

## Documentation

https://pharaonic.dev/packages/laravel/sluggable

Keep this file factual and package-specific. General Pharaonic engineering policy belongs in the private engineering repository, not here.
