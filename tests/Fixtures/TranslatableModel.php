<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Sluggable\Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;
use Pharaonic\Laravel\Translatable\Translatable;

/**
 * Boots Translatable before a child's own traits: Laravel boots a parent's traits first.
 */
abstract class TranslatableModel extends Model
{
    use Translatable;
}
