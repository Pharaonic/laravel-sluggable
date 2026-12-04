<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Sluggable\Tests\Feature;

use Pharaonic\Laravel\Sluggable\Tests\Fixtures\Article;
use Pharaonic\Laravel\Sluggable\Tests\Fixtures\ArticleTranslation;
use Pharaonic\Laravel\Sluggable\Tests\Fixtures\Post;
use Pharaonic\Laravel\Sluggable\Tests\Fixtures\TranslatedPost;
use Pharaonic\Laravel\Sluggable\Tests\TestCase;

class SlugWithKeyTest extends TestCase
{
    public function test_the_key_prefixes_the_slug(): void
    {
        $post = Post::create(['title' => 'Hello World']);

        $this->assertSame($post->id.'-hello-world', $post->slugWithKey());
        $this->assertSame($post->slugWithKey(), $post->slug_with_key);
    }

    public function test_the_key_alone_without_a_slug(): void
    {
        $post = Post::create(['title' => '']);

        $this->assertNull($post->slug);
        $this->assertSame((string) $post->id, $post->slugWithKey());
        $this->assertSame((string) $post->id, $post->slug_with_key);
    }

    public function test_a_translation_model_uses_its_parent_key(): void
    {
        (new Article)->save();
        $article = new Article;
        $article->save();
        $translation = ArticleTranslation::create(['article_id' => $article->id, 'locale' => 'en', 'title' => 'Hello']);

        $this->assertSame(2, $article->id);
        $this->assertSame(1, $translation->id);
        $this->assertSame('2-hello', $translation->slug_with_key);
    }

    public function test_a_translated_slug_in_the_current_or_given_locale(): void
    {
        $post = new TranslatedPost;
        $post->setTranslations('title', ['en' => 'Hello', 'ar' => 'مرحبا'])->save();

        $this->assertSame($post->id.'-hello', $post->slug_with_key);
        $this->assertSame($post->id.'-مرحبا', $post->slugWithKey('ar'));

        $this->app->setLocale('ar');

        $this->assertSame($post->id.'-مرحبا', $post->slug_with_key);
        $this->assertSame($post->id.'-hello', $post->slugWithKey('en'));
    }

    public function test_a_translated_slug_never_falls_back(): void
    {
        $english = new TranslatedPost;
        $english->setTranslations('title', ['en' => 'Only English'])->save();
        $arabic = new TranslatedPost;
        $arabic->setTranslations('title', ['ar' => 'عربي فقط'])->save();

        $this->assertSame((string) $arabic->id, $arabic->slug_with_key);
        $this->assertSame((string) $english->id, $english->slugWithKey('ar'));

        $this->app->setLocale('ar');

        $this->assertSame((string) $english->id, $english->slug_with_key, 'No fallback to the English slug.');
        $this->assertSame($arabic->id.'-عربي-فقط', $arabic->slug_with_key);
    }
}
