<?php

declare(strict_types=1);

namespace Tahiraga\I18nGuard\Commands;

use Illuminate\Console\Command;
use Tahiraga\I18nGuard\Data\Finding;
use Tahiraga\I18nGuard\I18nGuard;

final class CheckCommand extends Command
{
    protected $signature = 'i18n:check
        {--update-baseline : Record the current findings as the tolerated baseline}
        {--no-baseline : Ignore the baseline and report every finding}
        {--references-only : Only scan for unresolved keys referenced in code}
        {--parity-only : Only check locale parity}';

    protected $description = 'Find unresolved translation keys and locale drift across PHP/Blade and JS/Vue.';

    public function handle(I18nGuard $guard): int
    {
        $findings = [];

        if (! $this->option('parity-only')) {
            $findings = array_merge($findings, $guard->unresolvedReferences());
        }

        if (! $this->option('references-only')) {
            $findings = array_merge($findings, $guard->parityGaps());
        }

        $findings = Finding::sort($findings);
        $baseline = $guard->baseline();

        if ($this->option('update-baseline')) {
            $baseline->save($findings);

            $this->components->info(sprintf(
                'Baseline updated: %d finding(s) recorded at %s',
                count($findings),
                $baseline->path(),
            ));

            return self::SUCCESS;
        }

        $relevant = $this->option('no-baseline') ? $findings : $baseline->filter($findings);

        if ($relevant === []) {
            $this->components->info('No translation issues found.');

            $tolerated = count($findings);
            if (! $this->option('no-baseline') && $tolerated > 0) {
                $this->components->info(sprintf('%d known issue(s) tolerated by the baseline.', $tolerated));
            }

            return self::SUCCESS;
        }

        $this->report($relevant);

        $this->newLine();
        $this->components->error(sprintf('%d translation issue(s) found.', count($relevant)));
        $this->line('  Fix them, or run <comment>php artisan i18n:check --update-baseline</comment> to accept existing debt.');

        return self::FAILURE;
    }

    /**
     * @param  list<Finding>  $findings
     */
    private function report(array $findings): void
    {
        $unresolved = array_values(array_filter($findings, static fn (Finding $f): bool => $f->type === Finding::TYPE_UNRESOLVED));
        $parity = array_values(array_filter($findings, static fn (Finding $f): bool => $f->type === Finding::TYPE_PARITY));

        if ($unresolved !== []) {
            $this->newLine();
            $this->line(sprintf('<fg=red;options=bold>Unresolved keys referenced in code (%d)</>', count($unresolved)));
            foreach ($unresolved as $finding) {
                $this->line('  <fg=red>•</> '.$finding->message());
            }
        }

        if ($parity !== []) {
            $this->newLine();
            $this->line(sprintf('<fg=yellow;options=bold>Locale parity gaps (%d)</>', count($parity)));
            foreach ($parity as $finding) {
                $this->line('  <fg=yellow>•</> '.$finding->message());
            }
        }
    }
}
