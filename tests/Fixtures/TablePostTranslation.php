<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Sluggable\Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;

class TablePostTranslation extends Model
{
    protected $table = 'table_post_translations';

    /** @var bool */
    public $timestamps = false;

    /** @var array<int, string> */
    protected $fillable = ['table_post_id', 'locale', 'title', 'slug'];
}
