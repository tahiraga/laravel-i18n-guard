# Changelog

All notable changes to `laravel-i18n-guard` will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [0.1.0] - 2026-06-22

### Added

- Unresolved-key scanner for PHP, Blade, JS, TS and Vue, with an Inertia-aware
  JS namespace to mirror a merged front-end translation blob.
- Locale parity scanner reporting keys (and whole files) present in the source
  locale but missing elsewhere.
- Baseline mechanism to tolerate existing debt and fail only on new findings.
- `i18n:check` Artisan command with `--update-baseline`, `--no-baseline`,
  `--references-only` and `--parity-only`.
- `AssertsTranslationIntegrity` trait for gating translations from a test suite.
- Configurable scan paths, helpers, locales and lang path.

[Unreleased]: https://github.com/tahiraga/laravel-i18n-guard/compare/0.1.0...HEAD
[0.1.0]: https://github.com/tahiraga/laravel-i18n-guard/releases/tag/0.1.0
