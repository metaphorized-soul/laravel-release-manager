<?php

declare(strict_types=1);

namespace Sunnynath\LaravelReleaseManager\Tests\Feature;

use Sunnynath\LaravelReleaseManager\Facades\Release;
use Sunnynath\LaravelReleaseManager\Services\ReleaseCache;
use Sunnynath\LaravelReleaseManager\Tests\TestCase;

final class ReleaseCacheTest extends TestCase
{
    public function test_resolved_version_is_cached_when_enabled(): void
    {
        $this->releaseCache()->forget();
        $this->app['config']->set('release-manager.version', '1.0.0');

        $this->assertSame('1.0.0', (string) Release::version());

        $this->app['config']->set('release-manager.version', '2.0.0');

        $this->assertSame('1.0.0', (string) Release::version());
    }

    public function test_release_metadata_is_cached_when_enabled(): void
    {
        $this->releaseCache()->forget();
        $this->app['config']->set('release-manager.version', '1.0.0');
        $this->app['config']->set('release-manager.build.number', '100');

        $metadata = Release::metadata();

        $this->assertSame('1.0.0', (string) $metadata->version());
        $this->assertSame('100', $metadata->buildNumber());

        $this->app['config']->set('release-manager.version', '2.0.0');
        $this->app['config']->set('release-manager.build.number', '200');

        $cachedMetadata = Release::metadata();

        $this->assertSame('1.0.0', (string) $cachedMetadata->version());
        $this->assertSame('100', $cachedMetadata->buildNumber());
    }

    public function test_cache_can_be_disabled(): void
    {
        $this->releaseCache()->forget();
        $this->app['config']->set('release-manager.cache.enabled', false);
        $this->app['config']->set('release-manager.version', '1.0.0');

        $this->assertSame('1.0.0', (string) Release::version());

        $this->app['config']->set('release-manager.version', '2.0.0');

        $this->assertSame('2.0.0', (string) Release::version());
    }

    private function releaseCache(): ReleaseCache
    {
        return $this->app->make(ReleaseCache::class);
    }
}
