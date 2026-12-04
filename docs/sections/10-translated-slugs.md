## Translated Slugs

With [Laravel Translatable](https://pharaonic.dev/packages/laravel/translatable) 10.1 or later, a slug that is one of the model's translated fields gets one slug per locale. Each is made from the source in the same locale and is unique within that locale only. It works with every Translatable strategy: json, columns and table.

```php title="app/Models/Page.php"
use Illuminate\Database\Eloquent\Model;
use Pharaonic\Laravel\Sluggable\Sluggable;
use Pharaonic\Laravel\Translatable\Contracts\JsonTranslatable;
use Pharaonic\Laravel\Translatable\Translatable;

class Page extends Model implements JsonTranslatable
{
    use Translatable;
    use Sluggable;

    protected $translatables = ['title', 'slug'];
    protected $sluggable = 'title';
}
```

```php
$page = new Page;
$page->setTranslation('title', 'en', 'About us')
    ->setTranslation('title', 'ar', 'من نحن')
    ->save();

$page->getTranslation('slug', 'en'); // "about-us"
$page->getTranslation('slug', 'ar'); // "من-نحن"
```

Nothing else is declared: Sluggable sees that `slug` is translated. Slugs are made while the translations are saved, so the trait order doesn't matter.

### Finding by Slug

`findBySlug()`, `findBySlugOrFail()` and `whereSlug()` take a locale, the current locale when omitted. Only that locale is searched, never the fallback locale, so a URL never serves a page in another language.

```php
Page::findBySlug('about-us');                    // the current locale
Page::findBySlug('من-نحن', locale: 'ar');
Page::findBySlugOrFail($slug, ['*'], 'ar');
Page::query()->whereSlug('من-نحن', 'ar')->first();
```

`slug_with_key` uses the current locale's slug, and `slugWithKey()` takes a locale. Without a slug in that locale, it is the key alone, never another locale's slug:

```php
$page->slug_with_key;        // "7-about-us" in English
$page->slugWithKey('ar');    // "7-من-نحن"
$english->slugWithKey('ar'); // "8" (no Arabic slug)
```

### Rules

- A locale gets a slug when its source has a value and its slug is empty (`on_create`), also when the locale is added later.
- With `on_update`, a locale's slug is regenerated when its source changed in that locale and the slug was not changed by hand. Other locales are kept.
- A slug given by hand is kept.
- Every option (`separator`, `unique`, `max_length`, `include_trashed`, …) applies per locale.
- A source that isn't translated slugs every locale the model has from the same value. A callable source receives the locale as its second argument: `fn ($page, $locale) => $page->getTranslation('title', $locale)`.
- Like every model event, slugs are not made inside `Model::withoutEvents()`.
- A translated slug can't have a unique index in the database, so two saves at the same moment can produce the same slug.
