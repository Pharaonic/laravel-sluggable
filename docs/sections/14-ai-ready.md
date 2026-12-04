## AI Ready

Laravel Sluggable is AI ready. It ships [Laravel Boost](https://laravel.com/docs/boost) resources, so the coding agent in your application (Claude Code, Cursor, Codex, Copilot, Gemini CLI, Junie…) knows how to use the package.

### Install

With Laravel Boost in your application, run:

```bash title="Terminal" no-line-numbers
php artisan boost:install
```

Boost finds the package's guideline and skill in `vendor/` and lists Laravel Sluggable among the packages to add; choose it and the agents you use. After updating the package, refresh them with:

```bash title="Terminal" no-line-numbers
php artisan boost:update
```

Requirements: Laravel 11.45.3 or later. Boost 2 (PHP 8.2+) installs the guideline and the skill; Boost 1 installs the guideline only. Earlier Laravel 11 releases have no Boost.

### What the Agent Learns

| Resource | Loaded | Covers |
| --- | --- | --- |
| Guideline (`resources/boost/guidelines/core.blade.php`) | In every session | The three ways to declare slugs and their priority, sources, stable slugs, the unique index, finding by slug, the migration macro and the Blade directive |
| Skill `sluggable-development` | When the agent works on slugs | Every configuration style and option, callable sources, uniqueness and `max_length`, updates, translated slugs, the finders, the macro, the directive, publish tags, pitfalls and testing |

:::tip Keep Them Current
Add `@php artisan boost:update --ansi` to your Composer `post-update-cmd` scripts so the agent always matches the installed release.
:::
