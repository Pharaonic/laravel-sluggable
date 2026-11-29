<?php

namespace Pharaonic\Laravel\Sluggable\Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;
use Pharaonic\Laravel\Sluggable\Sluggable;
use Pharaonic\Laravel\Translatable\Contracts\JsonTranslatable;
use Pharaonic\Laravel\Translatable\Translatable;

/**
 * The same as TranslatedPost with the traits in the other order, regenerating on update.
 *
 * @property int $id
 */
class TranslatableFirstPost extends Model implements JsonTranslatable
{
    use Translatable;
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
