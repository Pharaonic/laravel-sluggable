<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Sluggable\Tests\Feature;

use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Pharaonic\Laravel\Sluggable\Tests\Fixtures\Post;
use Pharaonic\Laravel\Sluggable\Tests\TestCase;

class LegacyApiTest extends TestCase
{
    public function test_it_finds_by_slug(): void
    {
        $post = Post::create(['title' => 'Test Title']);

        $this->assertTrue($post->is(Post::findBySlug('test-title')));
        $this->assertTrue(Post::whereSlug('test-title')->exists());
        $this->assertNull(Post::findBySlug('missing'));
    }

    public function test_find_by_slug_or_fail_throws(): void
    {
        $this->expectException(ModelNotFoundException::class);

        Post::findBySlugOrFail('missing');
    }

    public function test_slug_with_key(): void
    {
        $post = Post::create(['title' => 'Test Title']);

        $this->assertSame($post->id.'-test-title', $post->slug_with_key);
    }

    public function test_blade_directive(): void
    {
        $this->assertSame('<?php echo slug($title); ?>', Blade::compileString('@slug($title)'));
    }

    public function test_migration_macro_creates_the_named_columns(): void
    {
        foreach (['slug', 'seo_slug', 'category_slug'] as $column) {
            $this->assertTrue(Schema::hasColumn('posts', $column));
        }
    }

    public function test_migration_macro_adds_a_unique_index(): void
    {
        DB::table('posts')->insert(['title' => 'First', 'slug' => 'taken', 'seo_slug' => 'seo-taken']);

        foreach (['slug' => 'taken', 'seo_slug' => 'seo-taken'] as $column => $value) {
            try {
                DB::table('posts')->insert(['title' => 'Second', $column => $value]);
                $this->fail("The {$column} column accepted a duplicate.");
            } catch (QueryException $exception) {
                $this->assertSame(1, DB::table('posts')->where($column, $value)->count());
            }
        }
    }
}
