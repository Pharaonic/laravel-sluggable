<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Sluggable\Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Pharaonic\Laravel\Sluggable\Sluggable;
use Pharaonic\Laravel\Translatable\Contracts\JsonTranslatable;
use Pharaonic\Laravel\Translatable\Translatable;

/**
 * JSON-translated title and slug: one slug per locale.
 *
 * @property int $id
 */
class TranslatedPost extends Model implements JsonTranslatable
{
    use Sluggable;
    use SoftDeletes;
    use Translatable;

    protected $table = 'translated_posts';

    /** @var array<int, string> */
    protected $translatables = ['title', 'slug'];

    /** @var string */
    protected $sluggable = 'title';
}
