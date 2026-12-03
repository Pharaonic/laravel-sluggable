<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Sluggable\Tests\Feature;

use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Pharaonic\Laravel\Sluggable\Tests\Fixtures\ColumnsTranslatedPost;
use Pharaonic\Laravel\Sluggable\Tests\Fixtures\TablePost;
use Pharaonic\Laravel\Sluggable\Tests\Fixtures\TablePostTranslation;
use Pharaonic\Laravel\Sluggable\Tests\Fixtures\TranslatableFirstPost;
use Pharaonic\Laravel\Sluggable\Tests\Fixtures\TranslatedPost;
use Pharaonic\Laravel\Sluggable\Tests\TestCase;

class TranslatedSlugsTest extends TestCase
{
    /**
     * @param  array<string, string>  $titles
     */
    private function translatedPost(array $titles, string $class = TranslatedPost::class): TranslatedPost|TranslatableFirstPost
    {
        $post = new $class;
        $post->setTranslations('title', $titles)->save();

        return $post;
    }

    public function test_each_locale_gets_a_slug_from_its_own_title(): void
    {
        $post = $this->translatedPost(['en' => 'Hello World', 'ar' => 'مرحبا بالعالم']);

        $this->assertSame('hello-world', $post->getTranslation('slug', 'en'));
        $this->assertSame('مرحبا-بالعالم', $post->getTranslation('slug', 'ar'));

        $row = DB::table('translated_posts')->where('id', $post->id)->first();
        $this->assertIsObject($row);
        $this->assertEquals(['en' => 'hello-world', 'ar' => 'مرحبا-بالعالم'], json_decode($row->slug, true));
    }

    public function test_the_trait_order_does_not_matter(): void
    {
        $post = $this->translatedPost(['en' => 'Hello', 'ar' => 'مرحبا'], TranslatableFirstPost::class);

        $this->assertSame('hello', $post->getTranslation('slug', 'en'));
        $this->assertSame('مرحبا', TranslatableFirstPost::query()->findOrFail($post->id)->getTranslation('slug', 'ar'));
    }

    public function test_slugs_are_unique_within_a_locale_only(): void
    {
        $first = $this->translatedPost(['en' => 'Hello', 'ar' => 'Hello']);
        $second = $this->translatedPost(['en' => 'Hello']);
        $third = $this->translatedPost(['en' => 'Hello', 'ar' => 'Hello']);

        $this->assertSame(['hello', 'hello'], [$first->getTranslation('slug', 'en'), $first->getTranslation('slug', 'ar')]);
        $this->assertSame('hello-2', $second->getTranslation('slug', 'en'));
        $this->assertNull($second->getTranslation('slug', 'ar'));
        $this->assertSame(['hello-3', 'hello-2'], [$third->getTranslation('slug', 'en'), $third->getTranslation('slug', 'ar')]);
    }

    public function test_the_highest_suffix_of_the_same_locale_is_used(): void
    {
        $this->translatedPost(['en' => 'Hello']);
        $taken = new TranslatedPost;
        $taken->setTranslation('title', 'ar', 'x')->setTranslation('slug', 'ar', 'hello-9')->save();
        $manual = new TranslatedPost;
        $manual->setTranslation('title', 'en', 'x')->setTranslation('slug', 'en', 'hello-4')->save();

        $this->assertSame('hello-5', $this->translatedPost(['en' => 'Hello'])->getTranslation('slug', 'en'));
    }

    public function test_like_wildcards_in_a_slug_do_not_create_false_collisions(): void
    {
        config(['pharaonic.sluggable.separator' => '_']);

        // Matches the unescaped pattern "hello_world_%", but is not one of its suffixes.
        $other = new TranslatedPost;
        $other->setTranslation('title', 'en', 'x')->setTranslation('slug', 'en', 'helloXworldX9')->save();

        $this->assertSame('hello_world', $this->translatedPost(['en' => 'Hello World'])->getTranslation('slug', 'en'));
        $this->assertSame('hello_world_2', $this->translatedPost(['en' => 'Hello World'])->getTranslation('slug', 'en'));
    }

    public function test_a_given_slug_is_kept(): void
    {
        $post = new TranslatedPost;
        $post->setTranslation('title', 'en', 'Hello')->setTranslation('slug', 'en', 'custom')->save();

        $this->assertSame('custom', $post->getTranslation('slug', 'en'));
    }

    public function test_a_locale_added_later_gets_its_slug(): void
    {
        $post = $this->translatedPost(['en' => 'Hello']);

        $post->setTranslation('title', 'ar', 'مرحبا')->save();

        $this->assertSame('hello', $post->getTranslation('slug', 'en'));
        $this->assertSame('مرحبا', TranslatedPost::query()->findOrFail($post->id)->getTranslation('slug', 'ar'));
    }

    public function test_slugs_are_kept_on_update_by_default(): void
    {
        $post = $this->translatedPost(['en' => 'Hello']);

        $post->setTranslation('title', 'en', 'Goodbye')->save();

        $this->assertSame('hello', TranslatedPost::query()->findOrFail($post->id)->getTranslation('slug', 'en'));
    }

    public function test_on_update_regenerates_only_the_changed_locales(): void
    {
        $post = $this->translatedPost(['en' => 'Hello', 'ar' => 'مرحبا'], TranslatableFirstPost::class);

        $post->setTranslation('title', 'en', 'Goodbye')->save();

        $post = TranslatableFirstPost::query()->findOrFail($post->id);
        $this->assertSame('goodbye', $post->getTranslation('slug', 'en'));
        $this->assertSame('مرحبا', $post->getTranslation('slug', 'ar'));
    }

    public function test_on_update_keeps_a_slug_changed_by_hand(): void
    {
        $post = $this->translatedPost(['en' => 'Hello'], TranslatableFirstPost::class);

        $post->setTranslation('title', 'en', 'Goodbye')->setTranslation('slug', 'en', 'manual')->save();

        $this->assertSame('manual', TranslatableFirstPost::query()->findOrFail($post->id)->getTranslation('slug', 'en'));
    }

    public function test_on_update_keeps_the_slug_when_it_would_be_the_same(): void
    {
        $this->translatedPost(['en' => 'Hello'], TranslatableFirstPost::class);
        $post = $this->translatedPost(['en' => 'Hello'], TranslatableFirstPost::class);

        $post->setTranslation('title', 'en', 'hello')->save();

        $this->assertSame('hello-2', TranslatableFirstPost::query()->findOrFail($post->id)->getTranslation('slug', 'en'));
    }

    public function test_max_length_applies_per_locale_with_the_suffix(): void
    {
        $first = $this->translatedPost(['en' => 'Hello wonderful world'], TranslatableFirstPost::class);
        $second = $this->translatedPost(['en' => 'Hello wonderful world'], TranslatableFirstPost::class);
        $third = $this->translatedPost(['en' => 'Helloworldwide'], TranslatableFirstPost::class);
        $fourth = $this->translatedPost(['en' => 'Helloworldwide'], TranslatableFirstPost::class);

        $this->assertSame('hello', $first->getTranslation('slug', 'en'));
        $this->assertSame('hello-2', $second->getTranslation('slug', 'en'));
        $this->assertSame('helloworldwi', $third->getTranslation('slug', 'en'));
        $this->assertSame('helloworld-2', $fourth->getTranslation('slug', 'en'));
    }

    public function test_find_by_slug_searches_one_locale_without_fallback(): void
    {
        $post = $this->translatedPost(['en' => 'Hello', 'ar' => 'مرحبا']);
        $english = $this->translatedPost(['en' => 'Only English']);

        $this->assertTrue($post->is(TranslatedPost::findBySlug('hello')));
        $this->assertNull(TranslatedPost::findBySlug('مرحبا'));
        $this->assertTrue($post->is(TranslatedPost::findBySlug('مرحبا', ['*'], 'ar')));
        $this->assertTrue($post->is(TranslatedPost::query()->whereSlug('مرحبا', 'ar')->first()));

        $this->app->setLocale('ar');

        $this->assertTrue($post->is(TranslatedPost::findBySlug('مرحبا')));
        $this->assertNull(TranslatedPost::findBySlug('only-english'), 'No fallback to the fallback locale.');
        $this->assertTrue($english->is(TranslatedPost::findBySlugOrFail('only-english', ['*'], 'en')));

        $this->expectException(ModelNotFoundException::class);
        TranslatedPost::findBySlugOrFail('hello');
    }

    public function test_trashed_models_count_only_with_include_trashed(): void
    {
        $this->translatedPost(['en' => 'Hello'])->delete();

        $this->assertSame('hello', $this->translatedPost(['en' => 'Hello'])->getTranslation('slug', 'en'));
    }

    public function test_the_columns_strategy_and_a_callable_source_with_the_locale(): void
    {
        $post = new ColumnsTranslatedPost(['code' => 'X1']);
        $post->setTranslations('title', ['en' => 'Hello', 'ar' => 'مرحبا'])->save();
        $again = new ColumnsTranslatedPost(['code' => 'X1']);
        $again->setTranslations('title', ['en' => 'Hello'])->save();

        $row = DB::table('columns_translated_posts')->where('id', $post->id)->first();
        $this->assertIsObject($row);
        $this->assertSame('x1-hello', $row->slug_en);
        $this->assertSame('x1-مرحبا', $row->slug_ar);
        $this->assertSame('x1-hello-2', $again->getTranslation('slug', 'en'));
        $this->assertTrue($post->is(ColumnsTranslatedPost::findBySlug('x1-مرحبا', ['*'], 'ar')));
    }

    public function test_the_table_strategy(): void
    {
        $post = new TablePost;
        $post->setTranslations('title', ['en' => 'Hello', 'ar' => 'مرحبا'])->save();
        $again = new TablePost;
        $again->setTranslations('title', ['en' => 'Hello', 'ar' => 'أهلا'])->save();

        $this->assertSame(
            ['ar' => 'مرحبا', 'en' => 'hello'],
            TablePostTranslation::query()->where('table_post_id', $post->id)->orderBy('locale')->pluck('slug', 'locale')->all()
        );
        $this->assertSame('hello-2', $again->getTranslation('slug', 'en'));
        $this->assertSame('أهلا', $again->getTranslation('slug', 'ar'));
        $this->assertTrue($again->is(TablePost::findBySlug('hello-2')));
        $this->assertTrue($post->is(TablePost::findBySlug('مرحبا', ['*'], 'ar')));
    }
}
