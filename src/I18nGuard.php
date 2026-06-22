<?php

declare(strict_types=1);

namespace Tahiraga\I18nGuard;

use Illuminate\Contracts\Translation\Translator;
use Tahiraga\I18nGuard\Data\Finding;
use Tahiraga\I18nGuard\Scanners\CodeReferenceScanner;
use Tahiraga\I18nGuard\Scanners\LocaleParityScanner;
use Tahiraga\I18nGuard\Support\Baseline;

/**
 * Facade-free entry point that wires configuration into the scanners. Resolve it
 * from the container (it is registered as a singleton) in commands, tests, or
 * your own tooling.
 */
final class I18nGuard
{
    /**
     * @param  array<string, mixed>  $config
     */
    public function __construct(
        private readonly Translator $translator,
        private readonly array $config,
        private readonly string $basePath,
        private readonly string $langPath,
    ) {}

    /**
     * Keys referenced in code that do not resolve.
     *
     * @return list<Finding>
     */
    public function unresolvedReferences(): array
    {
        return (new CodeReferenceScanner(
            $this->translator,
            $this->defaultLocale(),
            $this->basePath,
            $this->config['php'] ?? [],
            $this->config['js'] ?? [],
        ))->scan();
    }

    /**
     * Keys present in the source locale but missing from another locale.
     *
     * @return list<Finding>
     */
    public function parityGaps(): array
    {
        if (! ($this->config['parity']['enabled'] ?? true)) {
            return [];
        }

        return (new LocaleParityScanner(
            $this->langPath,
            $this->defaultLocale(),
            $this->config['locales'] ?? null,
            (bool) ($this->config['parity']['report_extra'] ?? false),
        ))->scan();
    }

    /**
     * @return list<Finding>
     */
    public function allFindings(): array
    {
        return Finding::sort([...$this->unresolvedReferences(), ...$this->parityGaps()]);
    }

    public function baseline(): Baseline
    {
        return new Baseline(
            $this->config['baseline'] ?? $this->basePath.'/.i18n-guard-baseline.json',
        );
    }

    public function defaultLocale(): string
    {
        return (string) ($this->config['default_locale'] ?? 'en');
    }
}
