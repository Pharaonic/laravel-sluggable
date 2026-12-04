<p align="center"><a href="https://pharaonic.dev/packages/laravel/sluggable" target="_blank"><img src="https://raw.githubusercontent.com/Pharaonic/laravel-sluggable/develop/docs/cover.webp"></a></p>

<p align="center">
  <a href="https://php.net" target="_blank"><img src="https://img.shields.io/static/v1?label=PHP&message=8.3%20|%208.4%20|%208.5%20|%208.6&color=blue&style=flat-square" alt="PHP Version : 8.3 | 8.4 | 8.5 | 8.6"></a>
  <a href="https://laravel.com" target="_blank"><img src="https://img.shields.io/static/v1?label=Laravel&message=13.x&color=F05340&style=flat-square" alt="Laravel Version : 13.x"></a>
  <img src="https://img.shields.io/static/v1?label=License&message=MIT&color=brightgreen&style=flat-square" alt="License">
  <img src="https://github.com/Pharaonic/laravel-sluggable/actions/workflows/build.yml/badge.svg?branch=13.x" alt="Build">
  <br>
  <a href="https://packagist.org/packages/Pharaonic/laravel-sluggable" target="_blank"><img src="https://img.shields.io/static/v1?label=Packagist&message=pharaonic/laravel-sluggable&color=blue&logo=packagist&logoColor=white" alt="Source"></a>
  <a href="https://packagist.org/packages/pharaonic/laravel-sluggable" target="_blank"><img src="https://poser.pugx.org/pharaonic/laravel-sluggable/v" alt="Packagist Version"></a>
  <a href="https://packagist.org/packages/pharaonic/laravel-sluggable" target="_blank"><img src="https://poser.pugx.org/pharaonic/laravel-sluggable/downloads" alt="Packagist Downloads"></a>
  <a href="https://pharaonic.dev/packages/laravel/sluggable#ai-ready" target="_blank"><img src="https://img.shields.io/static/v1?label=AI%20Ready&message=Laravel%20Boost&color=8B5CF6&style=flat-square" alt="AI Ready: Laravel Boost"></a>
</p>

<h3 align="center">Simple, predictable slugs for Laravel Eloquent models.</h3>
<br>

## Installation

```bash
composer require pharaonic/laravel-sluggable
```

The service provider is registered automatically. Publish the configuration when you need to change it:

```bash
php artisan vendor:publish --tag=sluggable-config
```

## Usage

```php
use Illuminate\Database\Eloquent\Model;
use Pharaonic\Laravel\Sluggable\Attributes\Slug;
use Pharaonic\Laravel\Sluggable\Sluggable;

#[Slug(source: 'title')]
class Post extends Model
{
    use Sluggable;

    protected $fillable = ['title'];
}

Post::create(['title' => 'Hello World'])->slug; // "hello-world"
Post::create(['title' => 'Hello World'])->slug; // "hello-world-2"
```

Add the column with `$table->sluggable();` in your migration.

## Documentation

Full documentation: [Laravel Sluggable Documentation](https://pharaonic.dev/packages/laravel/sluggable).

## Support & Security

See [SUPPORT.md](SUPPORT.md) and [SECURITY.md](SECURITY.md). Contributions are welcome; see [CONTRIBUTING.md](CONTRIBUTING.md).

## License

MIT. See [LICENSE](LICENSE).
