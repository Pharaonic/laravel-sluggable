<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Sluggable\Tests\Fixtures;

use Pharaonic\Laravel\Sluggable\Sluggable;
use Pharaonic\Laravel\Translatable\Contracts\JsonTranslatable;

/**
 * The same as TranslatedPost with Translatable booted before Sluggable, regenerating on update.
 *
 * @property int $id
 */
class TranslatableFirstPost extends TranslatableModel implements JsonTranslatable
{
    use Sluggable;

    protected $table = 'translated_posts';

    /** @var array<int, string> */
    protected $translatables = ['title', 'slug'];

    /**
     * @return array<string, array<string, mixed>>
     */
    public function sluggable(): array
    {
        return ['slug' => ['source' => 'title', 'on_update' => true, 'max_length' => 12]];
    }
}
