<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Sluggable;

use Illuminate\Contracts\Database\Query\Expression;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Database\Grammar;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Pharaonic\Laravel\Sluggable\Attributes\Slug;
use Pharaonic\Slugify\Slugify;
use Pharaonic\Slugify\SlugOptions;
use ReflectionClass;
use Stringable;

/**
 * Simple API:   protected $sluggable = 'title';            // title -> slug
 * Advanced API: public function sluggable(): array          // column => source|options
 *
 * Priority: sluggable() method, class attributes, then property; never merged.
 *
 * A slug column that is a translated field of a Laravel Translatable model
 * (13.1+) gets one slug per locale, made from the source in that locale and
 * unique within it, when the model's translations are saved.
 *
 * @phpstan-type SluggableOptions array{source: mixed, separator: string, unique: bool, on_create: bool, on_update: bool, include_trashed: bool, max_length: int|null, ascii_only: bool, ascii_lang: string|null}
 */
trait Sluggable
{
    /** @var array<class-string, array<string, array<string, mixed>>> */
    protected static array $sluggableAttributeDefinitions = [];

    /**
     * Add the slug columns to the fillable list (only when the model uses one).
     *
     * @return void
     */
    public function initializeSluggable()
    {
        if (! empty($this->fillable)) {
            $this->fillable = array_values(array_unique(array_merge(
                array_filter($this->fillable, 'is_string'),
                array_keys($this->getSluggableDefinitions())
            )));
        }
    }

    /**
     * Generate the slugs on creating and updating.
     *
     * @return void
     */
    protected static function bootSluggable()
    {
        static::creating(function (self $model) {
            $model->generateSlugs(false);
        });

        static::updating(function (self $model) {
            $model->generateSlugs(true);
        });

        // Fired by Laravel Translatable before it collects the translations to save.
        static::registerModelEvent('savingTranslations', function (self $model) {
            $model->generateTranslatedSlugs();
        });
    }

    /**
     * The slug prefixed with the model key ("12-hello-world"), or the key alone
     * when there is no slug. A *Translation model uses its parent's key.
     *
     * @return string
     */
    public function getSlugWithKeyAttribute()
    {
        return $this->slugWithKey();
    }

    /**
     * The slug prefixed with the model key, or the key alone when there is no
     * slug. A translated slug is read in $locale (the current locale when null),
     * never in a fallback locale.
     */
    public function slugWithKey(?string $locale = null): string
    {
        $key = $this->getKey();
        $isTranslatable = substr(__CLASS__, -11) == 'Translation';
        $class = substr(__CLASS__, 0, -11);

        if ($isTranslatable && class_exists($class)) {
            $relation = Str::camel(class_basename($class));

            if (method_exists($this, $relation)) {
                $key = $this->getAttribute(Str::snake($relation).'_id');
            }
        }

        $slug = $this->isTranslatedSlug('slug')
            ? $this->translationValue('slug', $locale ?? $this->currentSlugLocale())
            : $this->getAttribute('slug');

        $key = is_scalar($key) ? (string) $key : '';
        $slug = is_scalar($slug) ? (string) $slug : '';

        return $slug === '' ? $key : $key.'-'.$slug;
    }

    /**
     * Conditional Where for Slug. A translated slug is matched in $locale
     * (the current locale when null) only, never in a fallback locale.
     *
     * @param  Builder<static>  $scope
     * @return Builder<static>
     */
    public function scopeWhereSlug(Builder $scope, string $slug, ?string $locale = null)
    {
        if ($this->isTranslatedSlug('slug')) {
            return $scope->where(function (Builder $query) use ($slug, $locale) {
                $this->whereTranslatedSlug($query, 'slug', $slug, $locale ?? $this->currentSlugLocale());
            });
        }

        return $scope->where('slug', $slug);
    }

    /**
     * Find a model by its slug.
     *
     * @param  array<int, string>  $columns  The columns to select.
     * @param  string|null  $locale  For a translated slug; the current locale when null.
     * @return \Illuminate\Database\Eloquent\Model|object|null
     */
    public static function findBySlug(string $slug, array $columns = ['*'], ?string $locale = null)
    {
        $query = static::query();
        self::callIfExists($query->getModel(), 'scopeWhereSlug', [$query, $slug, $locale]);

        return $query->first($columns);
    }

    /**
     * Find a model by its slug or throw an exception.
     *
     * @param  array<int, string>  $columns  The columns to select.
     * @param  string|null  $locale  For a translated slug; the current locale when null.
     * @return \Illuminate\Database\Eloquent\Model|object
     *
     * @throws \Illuminate\Database\Eloquent\ModelNotFoundException
     */
    public static function findBySlugOrFail(string $slug, array $columns = ['*'], ?string $locale = null)
    {
        $query = static::query();
        self::callIfExists($query->getModel(), 'scopeWhereSlug', [$query, $slug, $locale]);

        return $query->firstOrFail($columns);
    }

    /**
     * Resolve the slug definitions as [column => options].
     *
     * @internal
     *
     * @return array<string, SluggableOptions>
     */
    protected function getSluggableDefinitions(): array
    {
        if (is_array($definitions = self::callIfExists($this, 'sluggable'))) {
            // The sluggable() method wins over attributes and the property.
        } elseif (($definitions = $this->getSluggableAttributeDefinitions()) !== []) {
            // Class attributes override the legacy property as a complete set.
        } elseif (! empty($this->sluggable)) {
            $definitions = ['slug' => $this->sluggable];
        } else {
            return [];
        }

        $defaults = array_merge([
            'separator' => '-',
            'unique' => true,
            'on_create' => true,
            'on_update' => false,
            'include_trashed' => false,
            'max_length' => 255,
            'ascii_only' => false,
            'ascii_lang' => 'en',
        ], (array) config('pharaonic.sluggable', []));

        $resolved = [];

        foreach ($definitions as $column => $definition) {
            if (! is_array($definition) || ! array_key_exists('source', $definition)) {
                $definition = ['source' => $definition];
            }

            $resolved[(string) $column] = $this->normalizeSluggableOptions(array_merge($defaults, $definition));
        }

        return $resolved;
    }

    /**
     * Give every option its expected type, coercing scalars the way PHP's
     * non-strict mode did before (a numeric max_length, a scalar separator).
     *
     * @param  array<mixed>  $options
     * @return SluggableOptions
     */
    private function normalizeSluggableOptions(array $options): array
    {
        $maxLength = $options['max_length'] ?? null;
        $language = $options['ascii_lang'] ?? null;

        return [
            'source' => $options['source'] ?? null,
            'separator' => $this->sluggableString($options['separator'] ?? '-'),
            'unique' => (bool) ($options['unique'] ?? true),
            'on_create' => (bool) ($options['on_create'] ?? true),
            'on_update' => (bool) ($options['on_update'] ?? false),
            'include_trashed' => (bool) ($options['include_trashed'] ?? false),
            'max_length' => is_numeric($maxLength) && (int) $maxLength > 0 ? (int) $maxLength : null,
            'ascii_only' => (bool) ($options['ascii_only'] ?? false),
            'ascii_lang' => $language === null ? null : $this->sluggableString($language),
        ];
    }

    /**
     * The string form of a scalar or Stringable value; an empty string otherwise.
     *
     * @param  mixed  $value
     */
    private function sluggableString($value): string
    {
        return is_scalar($value) || $value instanceof Stringable ? (string) $value : '';
    }

    /**
     * Cache declarations only: defaults are resolved for each model instance.
     *
     * @internal
     *
     * @return array<string, array<string, mixed>>
     */
    protected function getSluggableAttributeDefinitions(): array
    {
        $class = static::class;

        if (! array_key_exists($class, static::$sluggableAttributeDefinitions)) {
            $definitions = [];

            foreach ((new ReflectionClass($class))->getAttributes(Slug::class) as $attribute) {
                $configuration = $attribute->newInstance();

                if (array_key_exists($configuration->target, $definitions)) {
                    throw new InvalidArgumentException(self::sluggableMessage('duplicate_target', ['target' => $configuration->target]));
                }

                $definitions[$configuration->target] = $configuration->toArray();
            }

            static::$sluggableAttributeDefinitions[$class] = $definitions;
        }

        return static::$sluggableAttributeDefinitions[$class];
    }

    /**
     * Generate every configured slug for the current save.
     *
     * @internal
     */
    protected function generateSlugs(bool $updating): void
    {
        foreach ($this->getSluggableDefinitions() as $column => $options) {
            // Translated slugs are made per locale in generateTranslatedSlugs().
            if ($this->isTranslatedSlug($column)) {
                continue;
            }

            if ($updating) {
                if (! $options['on_update'] || $this->isDirty($column)) {
                    continue;
                }

                if (is_string($options['source']) && ! $this->isDirty($options['source'])) {
                    continue;
                }
            } elseif (! $options['on_create'] || ! in_array($this->getAttribute($column), [null, ''], true)) {
                continue;
            }

            $slug = $this->makeSlug($options);
            $current = $this->sluggableString($this->getAttribute($column));

            if ($updating && $slug !== null && $this->isSameSlug($current, $slug, $options['separator'])) {
                continue;
            }

            if ($slug !== null && $options['unique']) {
                $slug = $this->makeSlugUnique($column, $slug, $options);
            }

            $this->setAttribute($column, $slug);
        }
    }

    /**
     * Generate the translated slugs, one per locale, before the translations are saved.
     *
     * A locale without a slug gets one when on_create is on; an existing slug is
     * regenerated only when on_update is on, its source changed in that locale
     * and the slug was not changed by hand.
     *
     * @internal
     */
    protected function generateTranslatedSlugs(): void
    {
        foreach ($this->getSluggableDefinitions() as $column => $options) {
            if (! $this->isTranslatedSlug($column)) {
                continue;
            }

            foreach ($this->translatedSlugLocales($options['source']) as $locale) {
                $current = $this->sluggableString($this->translationValue($column, $locale));

                if ($current === '') {
                    if (! $options['on_create']) {
                        continue;
                    }
                } elseif (! $options['on_update'] || $this->translationIsDirty($column, $locale) || ! $this->slugSourceIsDirty($options['source'], $locale)) {
                    continue;
                }

                $slug = $this->makeSlug($options, $locale);

                if ($current !== '' && $slug !== null && $this->isSameSlug($current, $slug, $options['separator'])) {
                    continue;
                }

                if ($slug !== null && $options['unique']) {
                    $slug = $this->makeTranslatedSlugUnique($column, $slug, $locale, $options);
                }

                if ($slug !== null) {
                    self::callIfExists($this, 'setTranslation', [$column, $locale, $slug]);
                }
            }
        }
    }

    /**
     * Whether the column is a translated field of a Laravel Translatable model.
     *
     * @internal
     */
    protected function isTranslatedSlug(string $column): bool
    {
        return self::callIfExists($this, 'isTranslatableField', [$column]) === true;
    }

    /**
     * The locales to slug: those of a translated source, otherwise those the model has.
     *
     * @internal
     *
     * @param  mixed  $source
     * @return list<string>
     */
    protected function translatedSlugLocales($source): array
    {
        $locales = [];

        if (is_string($source) && $this->isTranslatedSlug($source)) {
            $values = self::callIfExists($this, 'getTranslations', [$source]);

            foreach (is_array($values) ? $values : [] as $locale => $value) {
                if ($value !== null && $value !== '') {
                    $locales[] = (string) $locale;
                }
            }

            return $locales;
        }

        $translated = self::callIfExists($this, 'getTranslatedLocales');

        foreach (is_array($translated) ? $translated : [] as $locale) {
            $locales[] = $this->sluggableString($locale);
        }

        return $locales !== [] ? $locales : [$this->currentSlugLocale()];
    }

    /**
     * @internal
     *
     * @param  mixed  $source
     */
    protected function slugSourceIsDirty($source, string $locale): bool
    {
        if (! is_string($source)) {
            return true;
        }

        return $this->isTranslatedSlug($source) ? $this->translationIsDirty($source, $locale) : $this->isDirty($source);
    }

    /**
     * @internal
     *
     * @return mixed
     */
    protected function translationValue(string $field, string $locale)
    {
        return self::callIfExists($this, 'getTranslation', [$field, $locale]);
    }

    /** @internal */
    protected function translationIsDirty(string $field, string $locale): bool
    {
        return self::callIfExists($this, 'isTranslationDirty', [$field, $locale]) === true;
    }

    /**
     * An exact (or, with $like, an "or like") condition on one locale of a translated slug.
     *
     * @param  Builder<static>  $query
     *
     * @internal
     */
    protected function whereTranslatedSlug(Builder $query, string $column, string $value, string $locale, bool $like = false): void
    {
        self::callIfExists($this, $like ? 'scopeOrWhereTranslationLike' : 'scopeWhereTranslation', [$query, $column, $value, $locale]);
    }

    /**
     * Call a Laravel Translatable method when the object has it, null otherwise.
     * Sluggable never requires Translatable, so its methods are called by name.
     *
     * @internal
     *
     * @param  array<int, mixed>  $arguments
     * @return mixed
     */
    protected static function callIfExists(object $target, string $method, array $arguments = [])
    {
        $callback = [$target, $method];

        return method_exists($target, $method) && is_callable($callback) ? $callback(...$arguments) : null;
    }

    /** @internal */
    protected function currentSlugLocale(): string
    {
        $locale = config('app.locale');

        return is_string($locale) && $locale !== '' ? $locale : 'en';
    }

    /**
     * Slugify the source value; null when the result is empty. For a translated
     * slug, the source is read in $locale; a callable source receives it as its
     * second argument.
     *
     * @internal
     *
     * @param  SluggableOptions  $options
     *
     * @throws InvalidArgumentException when the source is neither an attribute name nor a callable.
     */
    protected function makeSlug(array $options, ?string $locale = null): ?string
    {
        $source = $options['source'];

        if (is_string($source)) {
            $value = $locale !== null && $this->isTranslatedSlug($source)
                ? $this->translationValue($source, $locale)
                : $this->getAttribute($source);
        } elseif (is_callable($source)) {
            $value = $source($this, $locale);
        } else {
            throw new InvalidArgumentException(self::sluggableMessage('invalid_source', ['type' => get_debug_type($source)]));
        }

        $slug = Slugify::of($this->sluggableString($value), new SlugOptions(
            $options['separator'],
            true,
            $options['ascii_only'],
            $options['ascii_lang'],
            true,
            $options['max_length']
        ))->toString();

        return $slug === '' ? null : $slug;
    }

    /**
     * Append the next free suffix (slug, slug-2, slug-3, ...) using one query per check.
     *
     * @internal
     *
     * @param  SluggableOptions  $options
     */
    protected function makeSlugUnique(string $column, string $slug, array $options, bool $shortened = false): string
    {
        $separator = $options['separator'];
        $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $slug.$separator);

        $query = $this->newQuery();

        if ($options['include_trashed']) {
            $query->withoutGlobalScope(SoftDeletingScope::class);
        }

        if ($this->exists) {
            $query->whereKeyNot($this->getKey());
        }

        $taken = $query
            ->where(function (Builder $query) use ($column, $slug, $escaped) {
                $query->where($column, $slug)
                    ->whereRaw($this->slugLikeExpression($column), [$escaped.'%'], 'or');
            })
            ->pluck($column)
            ->all();

        return $this->nextFreeSlug($slug, $taken, $options, $shortened, function (string $base) use ($column, $options) {
            return $this->makeSlugUnique($column, $base, $options, true);
        });
    }

    /**
     * The same as makeSlugUnique(), within one locale of a translated slug.
     *
     * @internal
     *
     * @param  SluggableOptions  $options
     */
    protected function makeTranslatedSlugUnique(string $column, string $slug, string $locale, array $options, bool $shortened = false): string
    {
        $separator = $options['separator'];
        $query = $this->newQuery();

        if ($options['include_trashed']) {
            $query->withoutGlobalScope(SoftDeletingScope::class);
        }

        if ($this->exists) {
            $query->whereKeyNot($this->getKey());
        }

        // The like pattern is not escaped: a wildcard only matches more rows, and
        // nextFreeSlug() keeps exact suffixes only.
        $candidates = $query
            ->where(function (Builder $query) use ($column, $slug, $separator, $locale) {
                $this->whereTranslatedSlug($query, $column, $slug, $locale);
                $this->whereTranslatedSlug($query, $column, $slug.$separator.'%', $locale, true);
            })
            ->get();

        $taken = [];

        foreach ($candidates as $candidate) {
            $taken[] = self::callIfExists($candidate, 'getTranslation', [$column, $locale]);
        }

        return $this->nextFreeSlug($slug, $taken, $options, $shortened, function (string $base) use ($column, $locale, $options) {
            return $this->makeTranslatedSlugUnique($column, $base, $locale, $options, true);
        });
    }

    /**
     * The slug itself when free, otherwise slug + separator + next suffix,
     * shortened (and looked up again through $again) to fit max_length.
     *
     * @internal
     *
     * @param  array<mixed>  $taken
     * @param  SluggableOptions  $options
     * @param  callable(string): string  $again
     */
    protected function nextFreeSlug(string $slug, array $taken, array $options, bool $shortened, callable $again): string
    {
        $separator = $options['separator'];

        if (! $shortened && ! in_array($slug, $taken, true)) {
            return $slug;
        }

        $pattern = '/^'.preg_quote($slug.$separator, '/').'(\d+)$/u';
        $suffix = 1;

        foreach ($taken as $value) {
            if (preg_match($pattern, $this->sluggableString($value), $matches)) {
                $suffix = max($suffix, (int) $matches[1]);
            }
        }

        $suffix = $separator.($suffix + 1);
        $maxLength = $options['max_length'];

        if ($maxLength !== null && mb_strlen($slug.$suffix) > $maxLength) {
            $base = mb_substr($slug, 0, max(0, $maxLength - mb_strlen($suffix)));

            while ($separator !== '' && $base !== '' && Str::endsWith($base, $separator)) {
                $base = mb_substr($base, 0, -mb_strlen($separator));
            }

            // The shortened base has its own suffixes, so look them up again.
            if ($base !== '' && $base !== $slug) {
                return $again($base);
            }
        }

        return $slug.$suffix;
    }

    /**
     * The "column like ? escape '!'" clause, with the column wrapped by the query grammar.
     *
     * @internal
     */
    protected function slugLikeExpression(string $column): Expression
    {
        return new class($column) implements Expression
        {
            public function __construct(private string $column) {}

            public function getValue(Grammar $grammar): string
            {
                return $grammar->wrap($this->column)." like ? escape '!'";
            }
        };
    }

    /**
     * Whether the current value is already this slug or one of its unique variants.
     *
     * @internal
     */
    protected function isSameSlug(string $current, string $slug, string $separator): bool
    {
        return $current === $slug
            || preg_match('/^'.preg_quote($slug.$separator, '/').'\d+$/u', $current) === 1;
    }

    /**
     * A package message in the current locale.
     *
     * @param  array<string, string>  $replace
     */
    private static function sluggableMessage(string $key, array $replace = []): string
    {
        $message = trans('sluggable::messages.'.$key, $replace);

        return is_string($message) ? $message : $key;
    }
}
