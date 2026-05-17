<?php

declare(strict_types=1);

namespace Sunnynath\LaravelReleaseManager\Tests;

use Orchestra\Testbench\TestCase as OrchestraTestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Sunnynath\LaravelReleaseManager\ReleaseManagerServiceProvider;

abstract class TestCase extends OrchestraTestCase
{
    /**
     * @param  \Illuminate\Foundation\Application  $app
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [
            ReleaseManagerServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('release-manager.version', '1.2.3');
        $app['config']->set('release-manager.sources.priority', ['config']);
        $app['config']->set('release-manager.cache.enabled', true);
        $app['config']->set('release-manager.cache.store', 'array');
        $app['config']->set('release-manager.cache.key_prefix', 'release-manager-tests');
        $app['config']->set('release-manager.build.number', '42');
        $app['config']->set('release-manager.build.commit', 'abc1234');
        $app['config']->set('release-manager.build.branch', 'main');
        $app['config']->set('release-manager.environment', 'testing');
        $app['config']->set('release-manager.channel', 'stable');
        $app['config']->set('release-manager.changelog_url', null);
        $app['config']->set('release-manager.compatibility.enabled', true);
        $app['config']->set('release-manager.compatibility.minimum_client_version', null);
        $app['config']->set('release-manager.compatibility.client_version_header', 'X-Client-Version');
        $app['config']->set('release-manager.compatibility.allow_missing_client_version', false);
        $app['config']->set('release-manager.compatibility.incompatible_status', 426);
    }

    protected function tearDown(): void
    {
        $this->removeRuntimeFixtures();

        parent::tearDown();
    }

    private function removeRuntimeFixtures(): void
    {
        $path = __DIR__.'/Fixtures/runtime';

        if (! is_dir($path)) {
            return;
        }

        $root = realpath(__DIR__);
        $target = realpath($path);

        if ($root === false || $target === false || ! str_starts_with($target, $root)) {
            return;
        }

        $items = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($target, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );

        foreach ($items as $item) {
            @chmod($item->getPathname(), 0777);
            $item->isDir() ? @rmdir($item->getPathname()) : @unlink($item->getPathname());
        }

        @chmod($target, 0777);
        @rmdir($target);
    }
}
