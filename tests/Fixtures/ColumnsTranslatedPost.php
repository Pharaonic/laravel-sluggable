<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Sluggable\Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;
use Pharaonic\Laravel\Sluggable\Sluggable;
use Pharaonic\Laravel\Translatable\Contracts\ColumnsTranslatable;
use Pharaonic\Laravel\Translatable\Translatable;

/**
 * Columns strategy (title_en, slug_ar…), with a callable source that receives the locale.
 *
 * @property int $id
 * @property string|null $code
 */
class ColumnsTranslatedPost extends Model implements ColumnsTranslatable
{
    use Sluggable;
    use Translatable;

    protected $table = 'columns_translated_posts';

    /** @var array<int, string> */
    protected $fillable = ['code'];

    /** @var array<int, string> */
    protected $translatables = ['title', 'slug'];

    /**
     * @return array<string, mixed>
     */
    public function sluggable(): array
    {
        return ['slug' => function (self $post, ?string $locale) {
            $title = $post->getTranslation('title', (string) $locale);

            return $post->code.' '.(is_string($title) ? $title : '');
        }];
    }
}
