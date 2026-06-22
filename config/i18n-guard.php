<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Default (source) locale
    |--------------------------------------------------------------------------
    |
    | The locale that acts as the structural source of truth. Every key that
    | exists here is expected to exist in every other locale, and code
    | references are resolved against this locale.
    |
    */

    'default_locale' => 'en',

    /*
    |--------------------------------------------------------------------------
    | Locales to check for parity
    |--------------------------------------------------------------------------
    |
    | Set to null to auto-detect every locale directory under the lang path.
    | Or pin an explicit list, e.g. ['en', 'nl', 'de', 'fr', 'pl'].
    |
    */

    'locales' => null,

    /*
    |--------------------------------------------------------------------------
    | Lang path
    |--------------------------------------------------------------------------
    |
    | Where the locale files live. Null uses the framework's lang_path()
    | (resources/lang on older apps, lang/ on Laravel 9+).
    |
    */

    'lang_path' => null,

    /*
    |--------------------------------------------------------------------------
    | PHP / Blade references
    |--------------------------------------------------------------------------
    |
    | Server-side translations resolve through Laravel's per-file namespace,
    | so a self-wrapped file (invoices.php => ['invoices' => ...]) is read as
    | invoices.invoices.* — the translator handles that for you.
    |
    */

    'php' => [
        'paths' => ['app', 'resources/views'],
        'extensions' => ['php'],
        'helpers' => ['__', 'trans', 'trans_choice', '@lang'],
        'exclude' => ['Tests', 'tests'],
    ],

    /*
    |--------------------------------------------------------------------------
    | JS / TS / Vue references
    |--------------------------------------------------------------------------
    |
    | Client-side translations are often read from a single merged blob that is
    | shared with the front end (e.g. via Inertia). If your app exposes that
    | blob under a namespace, set it here so `t('invoices.x')` is resolved as
    | `<namespace>.invoices.x`. Leave empty when the front end uses the same
    | keys as PHP (e.g. laravel-vue-i18n).
    |
    */

    'js' => [
        'enabled' => true,
        'paths' => ['resources/js'],
        'extensions' => ['vue', 'ts', 'js'],
        'helpers' => ['$t', 't', 'trans'],
        'namespace' => '',
        'exclude' => [],
    ],

    /*
    |--------------------------------------------------------------------------
    | Locale parity
    |--------------------------------------------------------------------------
    */

    'parity' => [
        'enabled' => true,
        // Also report keys present in a locale but absent from the source locale.
        'report_extra' => false,
    ],

    /*
    |--------------------------------------------------------------------------
    | Baseline
    |--------------------------------------------------------------------------
    |
    | Path to the file that records currently-tolerated findings. Existing debt
    | listed here is ignored; any NEW finding fails the check. Regenerate with
    | `php artisan i18n:check --update-baseline`.
    |
    */

    'baseline' => base_path('.i18n-guard-baseline.json'),

];
