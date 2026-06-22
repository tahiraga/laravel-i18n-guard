<?php

declare(strict_types=1);

namespace Tahiraga\I18nGuard\Testing;

use PHPUnit\Framework\Assert;
use Tahiraga\I18nGuard\Data\Finding;
use Tahiraga\I18nGuard\I18nGuard;

/**
 * Drop this into a test case (PHPUnit or Pest) to gate CI on translation
 * integrity from inside your existing suite:
 *
 *     public function test_translations_are_intact(): void
 *     {
 *         $this->assertTranslationIntegrity();
 *     }
 *
 * Findings recorded in the baseline are tolerated.
 */
trait AssertsTranslationIntegrity
{
    protected function i18nGuard(): I18nGuard
    {
        return app(I18nGuard::class);
    }

    public function assertNoUnresolvedTranslations(): void
    {
        $guard = $this->i18nGuard();
        $new = $guard->baseline()->filter($guard->unresolvedReferences());

        Assert::assertSame(
            [],
            array_map(static fn (Finding $f): string => $f->message(), $new),
            'Found translation keys referenced in code that do not resolve (and are not baselined).',
        );
    }

    public function assertNoLocaleParityGaps(): void
    {
        $guard = $this->i18nGuard();
        $new = $guard->baseline()->filter($guard->parityGaps());

        Assert::assertSame(
            [],
            array_map(static fn (Finding $f): string => $f->message(), $new),
            'Found keys present in the source locale but missing from another locale (and not baselined).',
        );
    }

    public function assertTranslationIntegrity(): void
    {
        $this->assertNoUnresolvedTranslations();
        $this->assertNoLocaleParityGaps();
    }
}
