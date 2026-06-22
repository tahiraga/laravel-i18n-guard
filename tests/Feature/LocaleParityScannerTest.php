<?php

declare(strict_types=1);

namespace Tahiraga\I18nGuard\Tests\Feature;

use Tahiraga\I18nGuard\Data\Finding;
use Tahiraga\I18nGuard\I18nGuard;
use Tahiraga\I18nGuard\Tests\TestCase;

final class LocaleParityScannerTest extends TestCase
{
    public function test_it_reports_missing_keys_and_missing_files(): void
    {
        $messages = array_map(
            static fn (Finding $f): string => $f->message(),
            app(I18nGuard::class)->parityGaps(),
        );
        sort($messages);

        $this->assertSame([
            '[nl] app.php: * (entire file missing)',
            '[nl] messages.php: nested.deep (missing)',
        ], $messages);
    }
}
