<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Sluggable\Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Pharaonic\Laravel\Sluggable\Sluggable;

/**
 * A *Translation row model: slug_with_key uses the parent's key.
 *
 * @property int $id
 * @property int $article_id
 * @property string|null $slug
 */
class ArticleTranslation extends Model
{
    use Sluggable;

    protected $table = 'article_translations';

    /** @var bool */
    public $timestamps = false;

    /** @var array<int, string> */
    protected $fillable = ['article_id', 'locale', 'title'];

    /** @var string */
    protected $sluggable = 'title';

    /**
     * @return BelongsTo<Article, $this>
     */
    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }
}
