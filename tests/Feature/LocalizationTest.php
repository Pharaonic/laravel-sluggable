<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Sluggable\Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use InvalidArgumentException;
use Pharaonic\Laravel\Sluggable\Attributes\Slug;
use Pharaonic\Laravel\Sluggable\Tests\Fixtures\MultiSlugPost;
use Pharaonic\Laravel\Sluggable\Tests\Fixtures\Post;
use Pharaonic\Laravel\Sluggable\Tests\TestCase;

class LocalizationTest extends TestCase
{
    protected function tearDown(): void
    {
        MultiSlugPost::$definitions = null;
        File::deleteDirectory($this->app->resourcePath('lang/vendor/sluggable'));
        File::deleteDirectory($this->app->configPath('pharaonic'));

        parent::tearDown();
    }

    public function test_messages_follow_the_current_locale(): void
    {
        $this->assertSame('Sluggable source and target must not be empty.', $this->messageOf(fn () => new Slug(source: '')));

        $this->app->setLocale('ar');
        $this->assertSame('يجب ألا يكون مصدر Sluggable أو هدفه فارغًا.', $this->messageOf(fn () => new Slug(source: '')));

        $this->app->setLocale('en');
        $this->assertSame('Sluggable source and target must not be empty.', $this->messageOf(fn () => new Slug(source: '')));
    }

    public function test_the_duplicate_target_message_is_translated(): void
    {
        $this->app->setLocale('ar');

        $message = $this->messageOf(function () {
            new #[Slug(source: 'title')] #[Slug(source: 'seo_title')] class extends Post
            {
            };
        });

        $this->assertSame('هدف Sluggable مكرر: slug', $message);
    }

    public function test_an_invalid_source_fails_with_a_translated_message(): void
    {
        MultiSlugPost::$definitions = ['slug' => ['source' => 42]];

        $this->assertSame(
            'A Sluggable source must be an attribute name or a callable, int given.',
            $this->messageOf(fn () => MultiSlugPost::create(['title' => 'Hello']))
        );
    }

    public function test_the_application_can_override_the_messages(): void
    {
        $path = $this->app->resourcePath('lang/vendor/sluggable/en');
        File::ensureDirectoryExists($path);
        File::put($path.'/messages.php', "<?php\n\nreturn ['empty_definition' => 'Custom message.'];\n");

        $this->assertSame('Custom message.', $this->messageOf(fn () => new Slug(source: '')));
    }

    public function test_every_publish_tag_publishes_the_translations_and_the_config(): void
    {
        foreach (['pharaonic', 'laravel-sluggable'] as $tag) {
            $this->publish($tag);
            $this->assertFileExists($this->app->resourcePath('lang/vendor/sluggable/ar/messages.php'), $tag);
            $this->assertFileExists($this->app->configPath('pharaonic/sluggable.php'), $tag);
        }

        foreach (['pharaonic-translations', 'sluggable-translations'] as $tag) {
            $this->publish($tag);
            $this->assertFileExists($this->app->resourcePath('lang/vendor/sluggable/en/messages.php'), $tag);
            $this->assertFileDoesNotExist($this->app->configPath('pharaonic/sluggable.php'), $tag);
        }

        foreach (['pharaonic-config', 'sluggable-config'] as $tag) {
            $this->publish($tag);
            $this->assertFileExists($this->app->configPath('pharaonic/sluggable.php'), $tag);
            $this->assertDirectoryDoesNotExist($this->app->resourcePath('lang/vendor/sluggable'), $tag);
        }
    }

    public function test_english_and_arabic_have_the_same_keys(): void
    {
        $english = require __DIR__.'/../../resources/lang/en/messages.php';
        $arabic = require __DIR__.'/../../resources/lang/ar/messages.php';

        $this->assertSame(array_keys($english), array_keys($arabic));
    }

    private function publish(string $tag): void
    {
        File::deleteDirectory($this->app->resourcePath('lang/vendor/sluggable'));
        File::deleteDirectory($this->app->configPath('pharaonic'));

        $this->assertSame(0, Artisan::call('vendor:publish', ['--tag' => $tag, '--force' => true]), $tag);
    }

    private function messageOf(callable $callback): string
    {
        try {
            $callback();
        } catch (InvalidArgumentException $exception) {
            return $exception->getMessage();
        }

        $this->fail('No InvalidArgumentException was thrown.');
    }
}
