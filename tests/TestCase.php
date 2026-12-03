<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Sluggable\Tests;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Orchestra\Testbench\TestCase as Orchestra;
use Pharaonic\Laravel\Sluggable\SluggableServiceProvider;
use Pharaonic\Laravel\Translatable\TranslatableServiceProvider;

abstract class TestCase extends Orchestra
{
    protected function setUp(): void
    {
        parent::setUp();

        // Server engines keep their tables between tests.
        Schema::dropAllTables();

        Schema::create('categories', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('name');
        });

        Schema::create('translated_posts', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->json('title')->nullable();
            $table->json('slug')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('columns_translated_posts', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('code')->nullable();
            $table->string('title_en')->nullable();
            $table->string('title_ar')->nullable();
            $table->string('slug_en')->nullable();
            $table->string('slug_ar')->nullable();
            $table->timestamps();
        });

        Schema::create('table_posts', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->timestamps();
        });

        Schema::create('table_post_translations', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('table_post_id');
            $table->string('locale');
            $table->string('title')->nullable();
            $table->string('slug')->nullable();
            $table->unique(['table_post_id', 'locale']);
        });

        Schema::create('articles', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->timestamps();
        });

        Schema::create('article_translations', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('article_id');
            $table->string('locale');
            $table->string('title')->nullable();
            $table->string('slug')->nullable();
        });

        Schema::create('posts', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('category_id')->nullable();
            $table->string('title')->nullable();
            $table->string('seo_title')->nullable();
            $table->sluggable();
            $table->sluggable('seo_slug');
            $table->sluggable('category_slug');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('long_posts', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->text('title')->nullable();
            $table->text('slug')->nullable();
        });
    }

    protected function getEnvironmentSetUp($app)
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', $this->databaseConnection());
        $app['config']->set('app.locale', 'en');
        $app['config']->set('app.fallback_locale', 'en');
    }

    /**
     * SQLite in memory, or the server named by SLUGGABLE_DB (mysql, mariadb, pgsql).
     *
     * @return array<string, mixed>
     */
    protected function databaseConnection(): array
    {
        $driver = getenv('SLUGGABLE_DB') ?: 'sqlite';

        if ($driver === 'sqlite') {
            return ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => ''];
        }

        $pgsql = $driver === 'pgsql';

        return [
            'driver' => $pgsql ? 'pgsql' : 'mysql',
            'host' => getenv('SLUGGABLE_DB_HOST') ?: '127.0.0.1',
            'port' => getenv('SLUGGABLE_DB_PORT') ?: ($pgsql ? '5432' : '3306'),
            'database' => getenv('SLUGGABLE_DB_DATABASE') ?: 'sluggable',
            'username' => getenv('SLUGGABLE_DB_USERNAME') ?: ($pgsql ? 'postgres' : 'root'),
            'password' => getenv('SLUGGABLE_DB_PASSWORD') ?: '',
            'charset' => $pgsql ? 'utf8' : 'utf8mb4',
            'collation' => $pgsql ? null : 'utf8mb4_unicode_ci',
            'prefix' => '',
            'schema' => 'public',
        ];
    }

    protected function getPackageProviders($app)
    {
        return [
            SluggableServiceProvider::class,
            TranslatableServiceProvider::class,
        ];
    }
}
