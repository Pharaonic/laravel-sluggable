## Upgrade Guide

### Within 11.x

Minor and patch releases on the 11.x line need no code changes. Read the [changelog](https://github.com/Pharaonic/laravel-sluggable/blob/11.x/CHANGELOG.md) for each release; the behavior changes it lists are the ones below.

#### 11.5 → 11.6

Laravel 11.15 or later is required (`illuminate/*` `^11.15`). On an earlier Laravel 11 release, update Laravel first, or stay on 11.5.

#### 11.4 → 11.5

- Every package file declares strict types. Slug options from the config, the `sluggable()` method or a `Slug` attribute are still accepted as before: a numeric `max_length` such as `'10'` keeps working.
- A source that is neither an attribute name nor a callable (for example `['source' => 42]`) throws `InvalidArgumentException` with a translated message, instead of PHP's `Error` about calling a non-callable.
- The exception messages are translated (English and Arabic). Code that compared the English message keeps working in the `en` locale; publish the translations with `--tag=sluggable-translations` to change them.
- `pharaonic/php-slugify` is required as `~8.2.2 || ~8.3.2 || ~8.4.1`, the latest patch of each PHP line. Those patches fix large custom rule sets and the Ukrainian override in mixed-case output; the lowercased slugs this package makes don't change.

#### 11.3 → 11.4

`slug_with_key` is the key alone when there is no slug (`"5"` instead of `"5-"`), and on a translated slug it no longer falls back to the fallback locale's slug.

### From 1.x, 2.x or 11.0.x to 11.x

1. Require the line matching your Laravel version: `composer require pharaonic/laravel-sluggable:^11.0` on Laravel 11.
2. `on_update` now defaults to `false`: an existing slug is kept when its source changes. Set `'on_update' => true` in `config/pharaonic/sluggable.php` (or per slug) to keep the old behavior.
3. A slug is generated on create only when its column is empty, so a slug you assign yourself is never overwritten.
4. When a model defines both `sluggable()` and `$sluggable`, the method wins and the two are not merged.
5. Unique suffixes continue from the highest existing one (`hello-7` is followed by `hello-8`) and respect `max_length`.
6. `$table->sluggable()` creates a nullable, unique column. Existing columns are not changed; add a unique index yourself if you want the database to guarantee uniqueness (see [Concurrent Saves](#unique-slugs)).
7. Republish the config if you published it before, and compare it with the [configuration](#configuration) options.

### Moving to another Laravel line

Every line from 6.x to 13.x has the same API. Require the line of your new Laravel version (`^7.0` on Laravel 7, and so on); no code changes are needed.
