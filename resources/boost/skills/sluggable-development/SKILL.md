---
name: sluggable-development
description: Generate unique, URL-friendly slugs for Eloquent models with pharaonic/laravel-sluggable, covering the Sluggable trait, the #[Slug] attributes, the sluggable() method and $sluggable property, callable sources, per-slug options, uniqueness and max_length, updates, translated slugs, finding models by slug, the sluggable migration macro and the slug Blade directive. Use when adding a slug to a model, building or looking up slug URLs, or changing how slugs are generated.
---

# Laravel Sluggable Development

## When to use this skill

Use this skill when a model needs a slug column: declaring the slug and its source, choosing its options, creating the column, finding a model by its slug, building links with the slug, or slugifying a value in a view.

## Setup

- `composer require pharaonic/laravel-sluggable`. The provider is auto-discovered.
- Optional config: `php artisan vendor:publish --tag=sluggable-config` creates `config/pharaonic/sluggable.php`, read from `pharaonic.sluggable` on every save (so `config([...])` at runtime applies to the next save).
- Messages: `php artisan vendor:publish --tag=sluggable-translations` publishes the English and Arabic exception messages to `lang/vendor/sluggable`. The `laravel-sluggable` and `pharaonic` tags publish both.

## Declaring slugs

Add the `Pharaonic\Laravel\Sluggable\Sluggable` trait and one of three configurations. Priority is `sluggable()` method, then `#[Slug]` attributes, then `$sluggable`; the chosen one is used alone, never merged with the others. An empty `sluggable()` result disables slugs.

```php
use Illuminate\Database\Eloquent\Model;
use Pharaonic\Laravel\Sluggable\Attributes\Slug;
use Pharaonic\Laravel\Sluggable\Sluggable;

// 1. Property: the "slug" column from one attribute, with the config options.
class Post extends Model
{
    use Sluggable;

    protected $sluggable = 'title';
}

// 2. Repeatable class attributes: one per slug column, a single attribute name as source.
#[Slug(source: 'title')]                                       // target: 'slug', source defaults to 'name'
#[Slug(source: 'seo_title', target: 'seo_slug', separator: '_', max_length: 100)]
class Page extends Model
{
    use Sluggable;
}

// 3. Method: column => source, or column => [options]; the only way to use a callable.
class Article extends Model
{
    use Sluggable;

    public function sluggable(): array
    {
        return [
            'slug' => 'title',
            'seo_slug' => ['source' => 'seo_title', 'on_update' => true],
            'category_slug' => fn ($article) => $article->category?->name ?? '',
        ];
    }
}
```

- `#[Slug]` arguments: `source`, `target`, and the options below; omitted ones come from the config. `max_length: 0` means no limit. Only attributes on the model class itself count, not a parent's. An empty source or target, or two attributes with the same target, throw `InvalidArgumentException`.
- Every key is a slug column that must exist.
- When the model defines `$fillable`, the slug columns are added to it. With `$guarded`, keep them unguarded yourself.

## Sources

| Source | Read as |
| --- | --- |
| `'title'` | `$model->getAttribute('title')` |
| `'category.name'` | the attribute named `category.name`, not a relation |
| `fn ($model) => ...` | the callable's return value (a translated slug also passes the locale as the second argument) |

An empty source, or one that slugifies to an empty string, sets the column to `null`. A source that is neither a string nor a callable throws `InvalidArgumentException`. Callables that read relations query them lazily; load them first when saving many models.

## Options

Each option resolves per slug: the slug's own option, then `config/pharaonic/sluggable.php`, then the default.

| Option | Default | Effect |
| --- | --- | --- |
| `separator` | `-` | Joins words and the unique suffix. |
| `unique` | `true` | Adds `-2`, `-3`, … when the slug is taken in its own column. |
| `on_create` | `true` | Makes the slug on create when the column is empty. |
| `on_update` | `false` | Remakes the slug on update when a string source is dirty (a callable source on every update). |
| `include_trashed` | `false` | Also checks soft-deleted rows for uniqueness. |
| `max_length` | `255` | Maximum length, suffix included; `null` for no limit. |
| `ascii_only` | `false` | Transliterates to ASCII (`Crème brûlée` → `creme-brulee`); otherwise Unicode letters are kept (`مرحبا-بالعالم`). |
| `ascii_lang` | `APP_LOCALE` or `en` | Language rules passed to PHP Slugify. |

## Uniqueness and updates

```php
Post::create(['title' => 'Hello'])->slug;      // "hello"
Post::create(['title' => 'Hello'])->slug;      // "hello-2" (highest existing suffix + 1)

$post = new Post(['title' => 'Hello']);
$post->slug = 'custom-url';                    // a slug set by hand is kept
$post->save();

$post->update(['title' => 'Goodbye']);         // slug unchanged unless on_update is on
```

- One query per column finds the slug and its `slug-N` variants; the current model is excluded on update. A too-long slug is shortened so the suffix fits `max_length`.
- With `on_update`, a new slug equal to the current one or one of its suffixed variants keeps the current slug, and a slug column changed in the same save wins.
- Slugs are not made inside `Model::withoutEvents()` or by query builder updates.

## Finding by slug

```php
Post::findBySlug('hello-world');                       // Model or null
Post::findBySlug('hello-world', ['id', 'title']);
Post::findBySlugOrFail($slug);                         // ModelNotFoundException
Post::query()->whereSlug($slug)->where('published', true)->first();
Post::where('seo_slug', $slug)->first();               // other slug columns: query them directly

$post->slug_with_key;                                  // "12-hello-world", or "12" without a slug
$post->slugWithKey();                                  // the same; a *Translation model uses its parent key
```

Route model binding: `Route::get('/posts/{post:slug}', ...)` works with the `slug` column.

## Translated slugs

With `pharaonic/laravel-translatable` (13.1 or later on this line, a suggested package), a slug column that is one of the model's translated fields gets one slug per locale, made from the source in that locale and unique within it, on the json, columns and table strategies. Nothing else is declared, and the trait order doesn't matter.

```php
class Page extends Model implements JsonTranslatable
{
    use Translatable;
    use Sluggable;

    protected $translatables = ['title', 'slug'];
    protected $sluggable = 'title';
}

$page->setTranslation('title', 'en', 'About us')->setTranslation('title', 'ar', 'من نحن')->save();
$page->getTranslation('slug', 'ar');                  // "من-نحن"

Page::findBySlug('من-نحن', locale: 'ar');             // the current locale when omitted, never a fallback
Page::findBySlugOrFail($slug, ['*'], 'ar');
Page::query()->whereSlug($slug, 'ar')->first();
$page->slugWithKey('ar');                             // "7-من-نحن", or "7" without an Arabic slug
```

Each locale follows `on_create` and `on_update` on its own; a source that isn't translated slugs every locale the model has from the same value.

## Migration macro

```php
Schema::create('posts', function (Blueprint $table) {
    $table->id();
    $table->string('title');
    $table->sluggable();               // string('slug')->nullable()->unique()
    $table->sluggable('seo_slug');
});
```

Existing rows keep a `null` slug when the column is added later; fill them once with a loop that sets each slug and saves.

## Blade directive

```blade
<a href="/tags/@slug($tag->name)">{{ $tag->name }}</a>
@slug($title, '_')
@slug($title, '-', true, 'de')         {{-- value, separator, ASCII only, language --}}
```

It slugifies any value with PHP Slugify's `slug()` helper, without the database or uniqueness, and echoes the result unescaped: never pass a separator from user input.

## Pitfalls

- Keep the unique index from `$table->sluggable()`. Two requests saving the same title at once can pick the same slug; the index rejects the second insert with `Illuminate\Database\QueryException`, and the package does not retry. Catch it and save again to get the next free slug. Translated slugs can't have that index.
- A soft-deleting model with the unique index needs `include_trashed`, or a slug still held by a trashed row fails at the database.
- With `unique` off, use a plain or non-unique indexed column.
- Turning on `on_update` changes URLs; redirect old slugs yourself.
- Keep `max_length` at or below the column length (`255` for the macro).

## Testing

Use normal database tests: create models and assert `$model->slug`, including the `-2` suffix for a duplicate source. Change options with `config(['pharaonic.sluggable.on_update' => true])` before the save under test. Assert on `InvalidArgumentException` and `ModelNotFoundException` classes, not messages, which follow the application locale.
