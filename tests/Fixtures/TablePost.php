<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Sluggable\Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;
use Pharaonic\Laravel\Sluggable\Sluggable;
use Pharaonic\Laravel\Translatable\Contracts\TableTranslatable;
use Pharaonic\Laravel\Translatable\Translatable;

/**
 * Table strategy: title and slug on TablePostTranslation rows.
 *
 * @property int $id
 */
class TablePost extends Model implements TableTranslatable
{
    use Sluggable;
    use Translatable;

    protected $table = 'table_posts';

    /** @var array<int, string> */
    protected $translatables = ['title', 'slug'];

    /** @var string */
    protected $sluggable = 'title';
}
