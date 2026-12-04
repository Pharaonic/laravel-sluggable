## Laravel Sluggable (pharaonic/laravel-sluggable)

Unique, URL-friendly slugs for Eloquent models, generated when a model is saved; the text is slugified by `pharaonic/php-slugify`. Use the `sluggable-development` skill for the full API; it is a Boost 2 addition, and Boost 1, the release for Laravel 10, installs this guideline only.

### Conventions

- Add the `Pharaonic\Laravel\Sluggable\Sluggable` trait, then configure the slugs one way: a `sluggable(): array` method, repeatable `#[Slug]` attributes (`Pharaonic\Laravel\Sluggable\Attributes\Slug`), or `protected $sluggable = 'title';`. That is also the priority, and the three are never merged.
- A string source is always an attribute name, never a relation path such as `category.name`: use a callable source (`fn ($model) => ...`) for relations and computed values.
- Slugs are made on create when the column is empty. `on_update` is off by default, so slugs (and links) stay stable; a slug set by hand is never overwritten.
- Create slug columns with the `$table->sluggable('slug')` migration macro: a nullable, unique string. The unique index is the only guarantee under concurrent saves: the package picks a free slug before the insert and does not retry a rejected one.
- `findBySlug()`, `findBySlugOrFail()`, `whereSlug()` and `slug_with_key` use the `slug` column only; query other slug columns directly.
- Options come from `config('pharaonic.sluggable')` (publish tag `sluggable-config`) unless set per slug.

### Main features

@verbatim
<code-snippet name="Declare slugs" lang="php">
use Pharaonic\Laravel\Sluggable\Attributes\Slug;
use Pharaonic\Laravel\Sluggable\Sluggable;

#[Slug(source: 'title')]                                  // target defaults to "slug"
#[Slug(source: 'seo_title', target: 'seo_slug', on_update: true)]
class Post extends Model
{
    use Sluggable;
}

Post::create(['title' => 'Hello World'])->slug;           // "hello-world", then "hello-world-2"
</code-snippet>
@endverbatim

@verbatim
<code-snippet name="Callable sources and options" lang="php">
public function sluggable(): array
{
    return [
        'slug' => 'title',
        'category_slug' => ['source' => fn ($post) => $post->category?->name ?? '', 'max_length' => 100],
    ];
}
</code-snippet>
@endverbatim

@verbatim
<code-snippet name="Find by slug" lang="php">
Post::findBySlug('hello-world');
Post::findBySlugOrFail($slug);
Post::query()->whereSlug($slug)->first();
$post->slug_with_key;                                     // "12-hello-world"
</code-snippet>
@endverbatim

@verbatim
<code-snippet name="Migration macro" lang="php">
Schema::create('posts', function (Blueprint $table) {
    $table->id();
    $table->string('title');
    $table->sluggable();                                  // string('slug')->nullable()->unique()
    $table->sluggable('seo_slug');
});
</code-snippet>
@endverbatim

@verbatim
<code-snippet name="Slugify any value in Blade" lang="blade">
<a href="/tags/@slug($tag->name)">{{ $tag->name }}</a>
</code-snippet>
@endverbatim
