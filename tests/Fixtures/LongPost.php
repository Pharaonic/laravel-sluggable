<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Sluggable\Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;
use Pharaonic\Laravel\Sluggable\Sluggable;

/**
 * Text columns, for slugs longer than a string column holds.
 *
 * @property int $id
 * @property string|null $title
 * @property string|null $slug
 */
class LongPost extends Model
{
    use Sluggable;

    public $timestamps = false;

    protected $table = 'long_posts';

    /** @var array<int, string> */
    protected $fillable = ['title'];

    /** @var string */
    protected $sluggable = 'title';
}
