<?php

declare(strict_types=1);

namespace Tahiraga\I18nGuard;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\ServiceProvider;
use Tahiraga\I18nGuard\Commands\CheckCommand;

final class I18nGuardServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/i18n-guard.php', 'i18n-guard');

        $this->app->singleton(I18nGuard::class, static function (Application $app): I18nGuard {
            /** @var array<string, mixed> $config */
            $config = $app['config']->get('i18n-guard', []);

            $langPath = $config['lang_path'] ?: $app->langPath();

            return new I18nGuard(
                $app['translator'],
                $config,
                $app->basePath(),
                $langPath,
            );
        });
    }

    public function boot(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->publishes([
            __DIR__.'/../config/i18n-guard.php' => $this->app->configPath('i18n-guard.php'),
        ], 'i18n-guard-config');

        $this->commands([CheckCommand::class]);
    }
}
