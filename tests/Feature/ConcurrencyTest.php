<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Sluggable\Tests\Feature;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Pharaonic\Laravel\Sluggable\Tests\Fixtures\Post;
use Pharaonic\Laravel\Sluggable\Tests\TestCase;

/**
 * The slug is chosen before the insert, so another request can take it in between.
 * The unique index rejects the second row; the package does not retry (documented).
 */
class ConcurrencyTest extends TestCase
{
    public function test_a_slug_taken_between_the_check_and_the_insert_is_rejected_by_the_index(): void
    {
        $this->takeTheSlugBeforeTheInsert();

        try {
            Post::create(['title' => 'Race Title']);
            $this->fail('The duplicate slug was saved.');
        } catch (QueryException $exception) {
            $this->assertSame(1, DB::table('posts')->where('slug', 'race-title')->count());
            $this->assertSame(1, DB::table('posts')->count());
        }
    }

    public function test_saving_again_after_the_violation_picks_the_next_free_slug(): void
    {
        $this->takeTheSlugBeforeTheInsert();

        try {
            Post::create(['title' => 'Race Title']);
            $this->fail('The duplicate slug was saved.');
        } catch (QueryException $exception) {
            // The documented recovery: save again.
        }

        $this->assertSame('race-title-2', Post::create(['title' => 'Race Title'])->slug);
    }

    /**
     * Simulates a competing request: once the slug is chosen, another writer stores it first.
     */
    private function takeTheSlugBeforeTheInsert(): void
    {
        $raced = false;

        // Boot the model first, so this listener runs after the one that makes the slug.
        new Post();

        Post::creating(function (Post $post) use (&$raced) {
            if (! $raced && $post->slug === 'race-title') {
                $raced = true;
                DB::table('posts')->insert(['title' => 'Other request', 'slug' => 'race-title']);
            }
        });
    }
}
