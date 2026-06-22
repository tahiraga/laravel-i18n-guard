<?php

declare(strict_types=1);

namespace Tahiraga\I18nGuard\Tests\Feature;

use Tahiraga\I18nGuard\Data\Finding;
use Tahiraga\I18nGuard\I18nGuard;
use Tahiraga\I18nGuard\Tests\TestCase;

final class CodeReferenceScannerTest extends TestCase
{
    public function test_it_reports_only_unresolved_keys_across_php_and_js(): void
    {
        $messages = array_map(
            static fn (Finding $f): string => $f->message(),
            app(I18nGuard::class)->unresolvedReferences(),
        );
        sort($messages);

        $this->assertSame([
            'Broken.vue -> menu.missing',
            'Broken.vue -> nope.gone',
            'broken.blade.php -> messages.does_not_exist',
            'broken.blade.php -> missing.key',
        ], $messages);
    }
}
