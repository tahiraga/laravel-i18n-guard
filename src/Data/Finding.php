<?php

declare(strict_types=1);

namespace Tahiraga\I18nGuard\Data;

/**
 * A single translation problem discovered by a scanner.
 *
 * Two flavours:
 *  - TYPE_UNRESOLVED: a key referenced in code that does not resolve.
 *  - TYPE_PARITY:     a key present in the source locale but missing elsewhere.
 */
final class Finding
{
    public const TYPE_UNRESOLVED = 'unresolved';

    public const TYPE_PARITY = 'parity';

    public function __construct(
        public readonly string $type,
        public readonly string $key,
        public readonly ?string $file = null,
        public readonly ?string $locale = null,
        public readonly ?string $detail = null,
    ) {}

    /**
     * A stable, human-readable identity used both for de-duplication and as the
     * line written to the baseline file.
     */
    public function signature(): string
    {
        if ($this->type === self::TYPE_PARITY) {
            return sprintf('parity | [%s] %s | %s', $this->locale, $this->file, $this->key);
        }

        return sprintf('unresolved | %s | %s', $this->file, $this->key);
    }

    /**
     * A short message for console / assertion output.
     */
    public function message(): string
    {
        if ($this->type === self::TYPE_PARITY) {
            return sprintf('[%s] %s: %s (%s)', $this->locale, $this->file, $this->key, $this->detail ?? 'missing');
        }

        return sprintf('%s -> %s', $this->file, $this->key);
    }

    /**
     * De-duplicate (by signature) and sort a list of findings.
     *
     * @param  iterable<Finding>  $findings
     * @return list<Finding>
     */
    public static function sort(iterable $findings): array
    {
        $seen = [];
        $out = [];

        foreach ($findings as $finding) {
            $signature = $finding->signature();
            if (isset($seen[$signature])) {
                continue;
            }
            $seen[$signature] = true;
            $out[] = $finding;
        }

        usort($out, static fn (Finding $a, Finding $b): int => $a->signature() <=> $b->signature());

        return $out;
    }
}
