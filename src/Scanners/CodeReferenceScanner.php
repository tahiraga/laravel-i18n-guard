<?php

declare(strict_types=1);

namespace Tahiraga\I18nGuard\Scanners;

use Illuminate\Contracts\Translation\Translator;
use Symfony\Component\Finder\Finder;
use Tahiraga\I18nGuard\Data\Finding;

/**
 * Scans source code for translation keys that do not resolve.
 *
 * Both Laravel's `__()` and the front-end `t()` helper return the raw key
 * string on a miss, so unresolved keys fail SILENTLY and surface only as
 * literal junk like "invoices.statuses.paid" in a rendered page or PDF. This
 * scanner makes that failure loud.
 *
 * It understands two resolution models:
 *  - PHP/Blade keys resolve directly through Laravel's translator.
 *  - JS/Vue keys resolve through an optional namespace prefix, mirroring a
 *    merged translation blob shared with the front end.
 */
final class CodeReferenceScanner
{
    /**
     * @param  array{paths?: list<string>, extensions?: list<string>, helpers?: list<string>, exclude?: list<string>}  $php
     * @param  array{enabled?: bool, paths?: list<string>, extensions?: list<string>, helpers?: list<string>, namespace?: string, exclude?: list<string>}  $js
     */
    public function __construct(
        private readonly Translator $translator,
        private readonly string $defaultLocale,
        private readonly string $basePath,
        private readonly array $php,
        private readonly array $js,
    ) {}

    /**
     * @return list<Finding>
     */
    public function scan(): array
    {
        $findings = $this->scanGroup($this->php, isJs: false);

        if ($this->js['enabled'] ?? true) {
            $findings = array_merge($findings, $this->scanGroup($this->js, isJs: true));
        }

        return Finding::sort($findings);
    }

    /**
     * @param  array<string, mixed>  $group
     * @return list<Finding>
     */
    private function scanGroup(array $group, bool $isJs): array
    {
        $directories = $this->existingDirectories($group['paths'] ?? []);

        if ($directories === []) {
            return [];
        }

        $finder = (new Finder)->files()->in($directories);

        foreach ($group['extensions'] ?? [] as $extension) {
            $finder->name('*.'.ltrim($extension, '.'));
        }

        foreach ($group['exclude'] ?? [] as $exclude) {
            $finder->notPath($exclude);
        }

        $pattern = $this->buildPattern($group['helpers'] ?? [], $isJs);
        $namespace = $isJs ? trim((string) ($group['namespace'] ?? ''), '.') : '';

        $findings = [];

        foreach ($finder as $file) {
            $content = (string) $file->getContents();

            if (! preg_match_all($pattern, $content, $matches)) {
                continue;
            }

            foreach (array_unique($matches[1]) as $key) {
                if (! str_contains($key, '.')) {
                    continue; // single-segment captures are not group/key translation references
                }

                $full = $namespace !== '' ? $namespace.'.'.$key : $key;

                if ($this->isMiss($full)) {
                    $findings[] = new Finding(
                        type: Finding::TYPE_UNRESOLVED,
                        key: $key,
                        file: $file->getRelativePathname(),
                    );
                }
            }
        }

        return $findings;
    }

    /**
     * A miss returns the key verbatim. An array means the key points at a valid
     * subtree (a dynamic prefix), which is not a miss.
     */
    private function isMiss(string $key): bool
    {
        $resolved = $this->translator->get($key, [], $this->defaultLocale);

        return is_string($resolved) && $resolved === $key;
    }

    /**
     * @param  list<string>  $helpers
     */
    private function buildPattern(array $helpers, bool $isJs): string
    {
        // Longer helpers first so `trans_choice` wins over `trans`.
        usort($helpers, static fn (string $a, string $b): int => strlen($b) <=> strlen($a));

        $alternation = implode('|', array_map(
            static fn (string $helper): string => preg_quote($helper, '~'),
            $helpers,
        ));

        $lookbehind = $isJs ? '(?<![\\w$])' : '(?<!\\w)';
        $quote = $isJs ? "['\"`]" : "['\"]";
        $key = $isJs
            ? '([a-zA-Z0-9_-]+(?:\\.[a-zA-Z0-9_-]+)*)'
            : '([a-zA-Z0-9_-]+(?:\\.[a-zA-Z0-9_-]+)+)';

        return '~'.$lookbehind.'(?:'.$alternation.')\\(\\s*'.$quote.$key.'~';
    }

    /**
     * @param  list<string>  $relativePaths
     * @return list<string>
     */
    private function existingDirectories(array $relativePaths): array
    {
        $directories = [];

        foreach ($relativePaths as $relative) {
            $absolute = $this->isAbsolute($relative) ? $relative : $this->basePath.'/'.$relative;

            if (is_dir($absolute)) {
                $directories[] = $absolute;
            }
        }

        return $directories;
    }

    private function isAbsolute(string $path): bool
    {
        return str_starts_with($path, '/') || (bool) preg_match('~^[A-Za-z]:[\\\\/]~', $path);
    }
}
