# Laravel i18n Guard

[![Tests](https://github.com/tahiraga/laravel-i18n-guard/actions/workflows/tests.yml/badge.svg)](https://github.com/tahiraga/laravel-i18n-guard/actions/workflows/tests.yml)
[![PHP](https://img.shields.io/badge/php-8.2%2B-777bb4.svg)](composer.json)
[![Laravel](https://img.shields.io/badge/laravel-12-ff2d20.svg)](composer.json)
[![License](https://img.shields.io/badge/license-MIT-blue.svg)](LICENSE.md)

**Catch unresolved translation keys and locale drift across your Laravel _and_ Inertia/Vue layers — before they ship.**

Laravel's `__()` and the front-end `t()` helper both return the **raw key string** when a translation is missing. So a typo'd or never-added key doesn't throw — it fails *silently* and surfaces as literal junk in a rendered page, a PDF, or an email:

> Your invoice **invoices.statuses.paid** is ready.

`i18n-guard` makes that failure loud. It scans your code for every translation reference, checks that each one actually resolves, and verifies every locale has the same keys — then fails CI on anything new.

---

## Why this exists

Most translation linters only look at your locale files. The bugs that actually reach production live in the **gap between the key you typed in code and the key that exists in the file** — and that gap is wider in an Inertia app, because the server and the client resolve keys through *different* paths:

- **PHP / Blade** resolve through Laravel's per-file namespace (`__('invoices.statuses.paid')`).
- **JS / Vue** often read a single merged translation blob shared with the front end, under its own namespace (`t('invoices.statuses.paid')` → `app.invoices.statuses.paid`).

`i18n-guard` understands both, so it catches the misses on *both* sides of the wire.

## Features

- 🔍 **Unresolved-key detection** across PHP, Blade, JS, TS and Vue.
- 🌐 **Locale parity** — every key in your source locale must exist in every other locale (missing files included).
- 🧩 **Inertia-aware** — configurable JS namespace mirrors the merged blob your front end actually reads.
- 🧱 **Baseline-backed adoption** — drop it into a messy codebase, record the existing debt, and only ever fail on *new* problems. Burn the baseline down over time.
- ✅ **CI-ready** — a single `php artisan i18n:check` with a meaningful exit code, plus a test-suite assertion trait.
- 🪶 Zero runtime footprint — it's a dev tool. No service calls, no schema, no migrations.

## Installation

```bash
composer require --dev tahiraga/laravel-i18n-guard
```

Publish the config (optional):

```bash
php artisan vendor:publish --tag=i18n-guard-config
```

## Usage

### On the command line

```bash
php artisan i18n:check
```

```text
Unresolved keys referenced in code (2)
  • resources/views/invoices/show.blade.php -> invoices.statuses.paidx
  • resources/js/Pages/Orders/Index.vue -> orders.filters.overduee

Locale parity gaps (2)
  • [de] orders.php: * (entire file missing)
  • [nl] invoices.php: invoices.pdf.document_title (missing)

  4 translation issue(s) found.
  Fix them, or run php artisan i18n:check --update-baseline to accept existing debt.
```

Exit code is `1` when there are new issues and `0` when clean — drop it straight into CI:

```yaml
- run: php artisan i18n:check
```

| Option | Description |
| --- | --- |
| `--update-baseline` | Record the current findings as the tolerated baseline. |
| `--no-baseline` | Ignore the baseline and report every finding. |
| `--references-only` | Only scan for unresolved keys referenced in code. |
| `--parity-only` | Only check locale parity. |

### From your test suite

Gate translations from inside the suite you already run, using the assertion trait:

```php
use Tahiraga\I18nGuard\Testing\AssertsTranslationIntegrity;

final class TranslationIntegrityTest extends TestCase
{
    use AssertsTranslationIntegrity;

    public function test_translations_are_intact(): void
    {
        $this->assertTranslationIntegrity();
    }
}
```

## Adopting on an existing codebase

A real app already has translation debt, and a tool that drowns you in 800 pre-existing failures gets switched off on day one. So `i18n-guard` works against a **baseline**:

```bash
# 1. Record everything that's broken today as "tolerated".
php artisan i18n:check --update-baseline

# 2. Commit the baseline.
git add .i18n-guard-baseline.json

# 3. From now on, CI only fails on NEW problems.
php artisan i18n:check
```

The baseline is a sorted, human-readable JSON file, so shrinking it shows up as a clean diff in code review. Delete lines as you fix the underlying keys.

## Configuration

`config/i18n-guard.php` (every option has a sensible default):

```php
return [
    'default_locale' => 'en',          // structural source of truth
    'locales' => null,                 // null = auto-detect locale directories

    'lang_path' => null,               // null = framework lang_path()

    'php' => [
        'paths' => ['app', 'resources/views'],
        'extensions' => ['php'],
        'helpers' => ['__', 'trans', 'trans_choice', '@lang'],
        'exclude' => ['Tests', 'tests'],
    ],

    'js' => [
        'enabled' => true,
        'paths' => ['resources/js'],
        'extensions' => ['vue', 'ts', 'js'],
        'helpers' => ['$t', 't', 'trans'],
        'namespace' => '',             // e.g. 'app' if your merged blob is exposed as `app`
        'exclude' => [],
    ],

    'parity' => [
        'enabled' => true,
        'report_extra' => false,       // also flag keys present in a locale but not the source
    ],

    'baseline' => base_path('.i18n-guard-baseline.json'),
];
```

### Matching your front-end setup

| Front-end setup | `js.namespace` |
| --- | --- |
| [laravel-vue-i18n](https://github.com/xiCO2k/laravel-vue-i18n) (shares Laravel's keys) | `''` |
| Inertia sharing a merged blob exposed as `app` | `'app'` |
| Not using JS translations | set `js.enabled` to `false` |

## How it works

1. **Reference scan.** Finder walks your configured paths; a tuned regex pulls every `__()`, `trans()`, `@lang()`, `t()`, `$t()` call. Each key is resolved through Laravel's translator against the source locale — a miss returns the key verbatim, which is exactly what production would render.
2. **Parity scan.** Each locale file is flattened to dot-keys and compared against the source locale, reporting missing keys and entirely missing files.
3. **Baseline filter.** Findings already recorded in the baseline are dropped; only new ones fail the check.

## Testing

```bash
composer install
composer test      # phpunit
composer lint      # pint --test
```

## Contributing

Issues and pull requests are welcome. Please run `composer test` and `composer lint` before opening a PR.

## License

The MIT License (MIT). See [LICENSE.md](LICENSE.md).
