<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Sluggable\Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;

/**
 * The parent of ArticleTranslation, whose slug_with_key uses this key.
 *
 * @property int $id
 */
class Article extends Model
{
    protected $table = 'articles';
}
