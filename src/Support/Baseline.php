<?php

declare(strict_types=1);

namespace Tahiraga\I18nGuard\Support;

use Tahiraga\I18nGuard\Data\Finding;

/**
 * The adoption mechanism: a JSON list of tolerated finding signatures.
 *
 * Drop the package into a codebase that already has translation debt, record a
 * baseline, and from then on only NEW problems fail the build. Burn the
 * baseline down over time.
 */
final class Baseline
{
    public function __construct(private readonly string $path) {}

    public function path(): string
    {
        return $this->path;
    }

    public function exists(): bool
    {
        return is_file($this->path);
    }

    /**
     * @return array<string, true> set of tolerated signatures
     */
    public function load(): array
    {
        if (! is_file($this->path)) {
            return [];
        }

        $decoded = json_decode((string) file_get_contents($this->path), true);

        if (! is_array($decoded)) {
            return [];
        }

        return array_fill_keys(array_map('strval', $decoded), true);
    }

    /**
     * Persist the given findings as the new tolerated baseline.
     *
     * @param  iterable<Finding>  $findings
     */
    public function save(iterable $findings): void
    {
        $signatures = [];
        foreach ($findings as $finding) {
            $signatures[$finding->signature()] = true;
        }

        $signatures = array_keys($signatures);
        sort($signatures);

        $directory = dirname($this->path);
        if (! is_dir($directory)) {
            mkdir($directory, 0o775, true);
        }

        file_put_contents(
            $this->path,
            json_encode($signatures, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE).PHP_EOL,
        );
    }

    /**
     * Return only the findings that are NOT recorded in the baseline.
     *
     * @param  iterable<Finding>  $findings
     * @return list<Finding>
     */
    public function filter(iterable $findings): array
    {
        $tolerated = $this->load();

        $out = [];
        foreach ($findings as $finding) {
            if (! isset($tolerated[$finding->signature()])) {
                $out[] = $finding;
            }
        }

        return $out;
    }
}
