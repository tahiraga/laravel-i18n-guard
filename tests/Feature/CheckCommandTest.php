<?php

declare(strict_types=1);

namespace Tahiraga\I18nGuard\Tests\Feature;

use Tahiraga\I18nGuard\Tests\TestCase;

final class CheckCommandTest extends TestCase
{
    public function test_it_fails_when_new_findings_exist(): void
    {
        $this->artisan('i18n:check')
            ->assertExitCode(1)
            ->expectsOutputToContain('translation issue(s) found');
    }

    public function test_update_baseline_makes_a_dirty_project_pass(): void
    {
        $this->artisan('i18n:check', ['--update-baseline' => true])->assertExitCode(0);
        $this->artisan('i18n:check')->assertExitCode(0);
    }

    public function test_no_baseline_flag_reports_every_finding(): void
    {
        $this->artisan('i18n:check', ['--update-baseline' => true])->assertExitCode(0);
        $this->artisan('i18n:check', ['--no-baseline' => true])->assertExitCode(1);
    }
}
