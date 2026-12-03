## API Reference

All methods live on the `Pharaonic\Laravel\Sluggable\Sluggable` trait.

### Model Configuration

| Member | Description |
| --- | --- |
| `protected $sluggable = 'title';` | Generate `slug` from one direct attribute, using the config. |
| `public function sluggable(): array` | Return `column => source` or `column => [options]` for any number of slugs. Takes precedence over PHP Attributes and `$sluggable`. |

### Methods

| Method | Description | Returns |
| --- | --- | --- |
| `Model::findBySlug(string $slug, array $columns = ['*'], ?string $locale = null)` | First model whose `slug` matches; a translated slug in `$locale` (the current locale when `null`). | `Model` or `null` |
| `Model::findBySlugOrFail(string $slug, array $columns = ['*'], ?string $locale = null)` | Same, but throws when missing. | `Model` (throws `ModelNotFoundException`) |
| `Model::whereSlug(string $slug, ?string $locale = null)` | Query scope on the `slug` column, or on one locale of a translated slug. | `Builder` |
| `$model->slugWithKey(?string $locale = null)` | `{key}-{slug}`, or the key alone without a slug; using the parent key for `*Translation` models. A translated slug is read in `$locale` (the current locale when `null`), with no fallback. | `string` |
| `$model->slug_with_key` | `slugWithKey()` in the current locale. | `string` |

`findBySlug`, `findBySlugOrFail`, `whereSlug` and `slug_with_key` use the `slug` column. For other slug columns, query them directly: `Post::where('seo_slug', $slug)->first()`.

### Slug Options

| Option | Default | Description |
| --- | --- | --- |
| `source` | — | Attribute name or callable. Per-slug only. A callable receives the model, and the locale for a [translated slug](#translated-slugs). |
| `separator` | `-` | Word and suffix separator. |
| `unique` | `true` | Append `-2`, `-3`, ... on collisions. |
| `on_create` | `true` | Generate on create when the slug column is empty. |
| `on_update` | `false` | Regenerate when the source changes. |
| `include_trashed` | `false` | Include soft-deleted rows in the uniqueness check. |
| `max_length` | `255` | Maximum length, suffix included. `null` for no limit. |
| `ascii_only` | `false` | Transliterate to ASCII. |
| `ascii_lang` | `APP_LOCALE` / `en` | Language hint for PHP Slugify. |

### Schema Macro

| Macro | Creates |
| --- | --- |
| `$table->sluggable(string $column = 'slug')` | `string($column)->nullable()->unique()` |

### Blade Directive

| Directive | Output |
| --- | --- |
| `@slug($value, $separator = '-', $asciiOnly = false, $language = 'en')` | The slugified value |

### Publish Tags

| Tag | Publishes |
| --- | --- |
| `sluggable-config`, `pharaonic-config` | `config/pharaonic/sluggable.php` |
| `sluggable-translations`, `pharaonic-translations` | `resources/lang/vendor/sluggable` |
| `laravel-sluggable`, `pharaonic` | Both |

### Exceptions

| Exception | When |
| --- | --- |
| `InvalidArgumentException` | A `Slug` attribute has an empty `source` or `target`, two `Slug` attributes share a `target`, or a source is neither an attribute name nor a callable. The message is translated (`sluggable::messages`). |
| `Illuminate\Database\QueryException` | Another request saved the same slug between the uniqueness check and the insert. See [Concurrent Saves](#unique-slugs). |
