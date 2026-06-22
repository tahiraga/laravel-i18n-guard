<?php

declare(strict_types=1);

namespace Tahiraga\I18nGuard\Scanners;

use Tahiraga\I18nGuard\Data\Finding;
use Tahiraga\I18nGuard\Support\ArrayFlattener;

/**
 * Compares every locale against the source locale and reports keys that exist
 * in the source but are missing elsewhere (and, optionally, the reverse).
 */
final class LocaleParityScanner
{
    /**
     * @param  list<string>|null  $locales  Null auto-detects locale directories.
     */
    public function __construct(
        private readonly string $langPath,
        private readonly string $defaultLocale,
        private readonly ?array $locales,
        private readonly bool $reportExtra = false,
    ) {}

    /**
     * @return list<Finding>
     */
    public function scan(): array
    {
        $base = rtrim($this->langPath, '/\\');
        $sourceDir = $base.'/'.$this->defaultLocale;

        if (! is_dir($sourceDir)) {
            return [];
        }

        $locales = $this->locales ?? $this->detectLocales($base);
        $findings = [];

        foreach (glob($sourceDir.'/*.php') ?: [] as $sourceFile) {
            $name = basename($sourceFile, '.php');
            $sourceKeys = ArrayFlattener::flatten($this->load($sourceFile));

            foreach ($locales as $locale) {
                if ($locale === $this->defaultLocale) {
                    continue;
                }

                $file = $base.'/'.$locale.'/'.$name.'.php';

                if (! is_file($file)) {
                    $findings[] = new Finding(
                        type: Finding::TYPE_PARITY,
                        key: '*',
                        file: $name.'.php',
                        locale: $locale,
                        detail: 'entire file missing',
                    );

                    continue;
                }

                $localeKeys = ArrayFlattener::flatten($this->load($file));

                foreach (array_keys($sourceKeys) as $key) {
                    if (! array_key_exists($key, $localeKeys)) {
                        $findings[] = new Finding(
                            type: Finding::TYPE_PARITY,
                            key: $key,
                            file: $name.'.php',
                            locale: $locale,
                            detail: 'missing',
                        );
                    }
                }

                if ($this->reportExtra) {
                    foreach (array_keys($localeKeys) as $key) {
                        if (! array_key_exists($key, $sourceKeys)) {
                            $findings[] = new Finding(
                                type: Finding::TYPE_PARITY,
                                key: $key,
                                file: $name.'.php',
                                locale: $locale,
                                detail: 'extra',
                            );
                        }
                    }
                }
            }
        }

        return Finding::sort($findings);
    }

    /**
     * @return list<string>
     */
    private function detectLocales(string $base): array
    {
        $locales = [];

        foreach (glob($base.'/*', GLOB_ONLYDIR) ?: [] as $dir) {
            $locales[] = basename($dir);
        }

        return $locales;
    }

    /**
     * @return array<array-key, mixed>
     */
    private function load(string $file): array
    {
        $data = require $file;

        return is_array($data) ? $data : [];
    }
}
