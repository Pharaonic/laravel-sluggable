<?php

declare(strict_types=1);

namespace Pharaonic\Laravel\Sluggable\Attributes;

use Attribute;
use InvalidArgumentException;

#[Attribute(Attribute::TARGET_CLASS | Attribute::IS_REPEATABLE)]
class Slug
{
    public function __construct(
        public string $source = 'name',
        public string $target = 'slug',
        public ?string $separator = null,
        public ?bool $unique = null,
        public ?bool $on_create = null,
        public ?bool $on_update = null,
        public ?bool $include_trashed = null,
        public ?int $max_length = null,
        public ?bool $ascii_only = null,
        public ?string $ascii_lang = null
    ) {
        if (trim($target) === '' || trim($source) === '') {
            throw new InvalidArgumentException(self::message('empty_definition'));
        }
    }

    /** @return array<string, string|int|bool> */
    public function toArray(): array
    {
        $options = [
            'source' => $this->source,
            'separator' => $this->separator,
            'unique' => $this->unique,
            'on_create' => $this->on_create,
            'on_update' => $this->on_update,
            'include_trashed' => $this->include_trashed,
            'max_length' => $this->max_length,
            'ascii_only' => $this->ascii_only,
            'ascii_lang' => $this->ascii_lang,
        ];

        return array_filter($options, static fn ($value) => $value !== null);
    }

    private static function message(string $key): string
    {
        $message = trans('sluggable::messages.'.$key);

        return is_string($message) ? $message : $key;
    }
}
