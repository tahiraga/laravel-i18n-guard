<?php

declare(strict_types=1);

namespace Tahiraga\I18nGuard\Tests\Feature;

use PHPUnit\Framework\TestCase;
use Tahiraga\I18nGuard\Data\Finding;
use Tahiraga\I18nGuard\Support\Baseline;

final class BaselineTest extends TestCase
{
    public function test_it_tolerates_recorded_findings_and_flags_new_ones(): void
    {
        $path = sys_get_temp_dir().'/i18n-guard-'.uniqid().'.json';
        $baseline = new Baseline($path);

        $known = [
            new Finding(Finding::TYPE_UNRESOLVED, 'foo.bar', 'a.blade.php'),
            new Finding(Finding::TYPE_PARITY, 'x.y', 'common.php', 'nl', 'missing'),
        ];

        $baseline->save($known);

        $this->assertFileExists($path);
        $this->assertSame([], $baseline->filter($known), 'Recorded findings must be tolerated.');

        $new = new Finding(Finding::TYPE_UNRESOLVED, 'baz.qux', 'b.vue');
        $filtered = $baseline->filter([...$known, $new]);

        $this->assertCount(1, $filtered);
        $this->assertSame('b.vue -> baz.qux', $filtered[0]->message());

        @unlink($path);
    }
}
