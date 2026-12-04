## Upgrade Guide

### Within 6.x

Minor and patch releases on the 6.x line need no code changes. Read the [changelog](https://github.com/Pharaonic/laravel-sluggable/blob/6.x/CHANGELOG.md) for each release; the behavior changes it lists are the ones below.

#### 6.3 → 6.4

- Every package file declares strict types. Slug options from the config, the `sluggable()` method or a `Slug` attribute are still accepted as before: a numeric `max_length` such as `'10'` keeps working.
- A source that is neither an attribute name nor a callable (for example `['source' => 42]`) throws `InvalidArgumentException` with a translated message, instead of PHP's `Error` about calling a non-callable.
- The exception messages are translated (English and Arabic). Code that compared the English message keeps working in the `en` locale; publish the translations with `--tag=sluggable-translations` to change them.
- `pharaonic/php-slugify` 8.0.5 is the minimum. Its 8.0.4 and 8.0.5 fixes don't change slugs made with the `voku/portable-ascii` 2.x release that 8.0.3 already required.

#### 6.2 → 6.3

`slug_with_key` is the key alone when there is no slug (`"5"` instead of `"5-"`), and on a translated slug it no longer falls back to the fallback locale's slug.

### From 1.x or 2.x to 6.x

1. Require the line matching your Laravel version: `composer require pharaonic/laravel-sluggable:^6.0` on Laravel 6.
2. `on_update` now defaults to `false`: an existing slug is kept when its source changes. Set `'on_update' => true` in `config/pharaonic/sluggable.php` (or per slug) to keep the old behavior.
3. A slug is generated on create only when its column is empty, so a slug you assign yourself is never overwritten.
4. When a model defines both `sluggable()` and `$sluggable`, the method wins and the two are not merged.
5. Unique suffixes continue from the highest existing one (`hello-7` is followed by `hello-8`) and respect `max_length`.
6. `$table->sluggable()` creates a nullable, unique column. Existing columns are not changed; add a unique index yourself if you want the database to guarantee uniqueness (see [Concurrent Saves](#unique-slugs)).
7. Republish the config if you published it before, and compare it with the [configuration](#configuration) options.

### Moving to another Laravel line

Every line from 6.x to 13.x has the same API. Require the line of your new Laravel version (`^7.0` on Laravel 7, and so on); no code changes are needed.
