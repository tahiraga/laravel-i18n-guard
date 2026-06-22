<?php

declare(strict_types=1);

namespace Tahiraga\I18nGuard\Tests;

use Orchestra\Testbench\TestCase as Orchestra;
use Tahiraga\I18nGuard\I18nGuardServiceProvider;

abstract class TestCase extends Orchestra
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->cleanBaseline();
    }

    protected function tearDown(): void
    {
        $this->cleanBaseline();

        parent::tearDown();
    }

    /**
     * @return list<class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [I18nGuardServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $fixtures = __DIR__.'/Fixtures';

        $app->useLangPath($fixtures.'/lang');

        $app['config']->set('i18n-guard.default_locale', 'en');
        $app['config']->set('i18n-guard.locales', null);
        $app['config']->set('i18n-guard.lang_path', $fixtures.'/lang');

        $app['config']->set('i18n-guard.php', [
            'paths' => [$fixtures.'/code/php'],
            'extensions' => ['php'],
            'helpers' => ['__', 'trans', 'trans_choice', '@lang'],
            'exclude' => [],
        ]);

        $app['config']->set('i18n-guard.js', [
            'enabled' => true,
            'paths' => [$fixtures.'/code/js'],
            'extensions' => ['vue', 'ts', 'js'],
            'helpers' => ['$t', 't', 'trans'],
            'namespace' => 'app',
            'exclude' => [],
        ]);

        $app['config']->set('i18n-guard.parity', [
            'enabled' => true,
            'report_extra' => false,
        ]);

        $app['config']->set('i18n-guard.baseline', $fixtures.'/tmp/baseline.json');
    }

    private function cleanBaseline(): void
    {
        $path = __DIR__.'/Fixtures/tmp/baseline.json';

        if (is_file($path)) {
            @unlink($path);
        }
    }
}
