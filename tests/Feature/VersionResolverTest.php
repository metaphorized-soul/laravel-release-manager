<?php

declare(strict_types=1);

namespace Sunnynath\LaravelReleaseManager\Tests\Feature;

use Sunnynath\LaravelReleaseManager\Facades\Release;
use Sunnynath\LaravelReleaseManager\Services\VersionResolver;
use Sunnynath\LaravelReleaseManager\Tests\TestCase;

final class VersionResolverTest extends TestCase
{
    private bool $hadReleaseVersion = false;

    private ?string $previousReleaseVersion = null;

    protected function setUp(): void
    {
        parent::setUp();

        $current = getenv('RELEASE_VERSION');
        $this->hadReleaseVersion = $current !== false;
        $this->previousReleaseVersion = $current === false ? null : (string) $current;

        $this->clearReleaseVersionEnvironment();
    }

    protected function tearDown(): void
    {
        $this->clearReleaseVersionEnvironment();

        if ($this->hadReleaseVersion) {
            putenv('RELEASE_VERSION='.$this->previousReleaseVersion);
            $_ENV['RELEASE_VERSION'] = $this->previousReleaseVersion;
            $_SERVER['RELEASE_VERSION'] = $this->previousReleaseVersion;
        }

        parent::tearDown();
    }

    public function test_default_source_priority_resolves_env_before_config(): void
    {
        $this->setReleaseVersionEnvironment('4.5.6');
        $this->app['config']->set('release-manager.version', '1.2.3');
        $this->app['config']->set('release-manager.sources.priority', ['env', 'config']);

        $version = $this->app->make(VersionResolver::class)->resolve();

        $this->assertSame('4.5.6', (string) $version);
    }

    public function test_configured_source_priority_is_deterministic(): void
    {
        $this->setReleaseVersionEnvironment('4.5.6');
        $this->app['config']->set('release-manager.version', '1.2.3');
        $this->app['config']->set('release-manager.sources.file.path', __DIR__.'/../Fixtures/VERSION');
        $this->app['config']->set('release-manager.sources.priority', ['file', 'config', 'env']);

        $version = $this->app->make(VersionResolver::class)->resolve();

        $this->assertSame('5.6.7-rc.1+file', (string) $version);
    }

    public function test_resolver_uses_fallback_when_sources_are_absent(): void
    {
        $this->app['config']->set('release-manager.version', null);
        $this->app['config']->set('release-manager.sources.file.path', __DIR__.'/../Fixtures/MISSING_VERSION');
        $this->app['config']->set('release-manager.sources.priority', ['env', 'config', 'file']);
        $this->app['config']->set('release-manager.fallback_version', '9.9.9+fallback');

        $version = $this->app->make(VersionResolver::class)->resolve();

        $this->assertSame('9.9.9+fallback', (string) $version);
    }

    public function test_release_manager_metadata_uses_resolved_version(): void
    {
        $this->setReleaseVersionEnvironment('7.8.9');
        $this->app['config']->set('release-manager.sources.priority', ['env', 'config']);

        $metadata = Release::metadata();

        $this->assertSame('7.8.9', (string) Release::version());
        $this->assertSame('7.8.9', $metadata->toArray()['version']);
        $this->assertSame('42', $metadata->buildNumber());
    }

    private function setReleaseVersionEnvironment(string $version): void
    {
        putenv('RELEASE_VERSION='.$version);
        $_ENV['RELEASE_VERSION'] = $version;
        $_SERVER['RELEASE_VERSION'] = $version;
    }

    private function clearReleaseVersionEnvironment(): void
    {
        putenv('RELEASE_VERSION');
        unset($_ENV['RELEASE_VERSION'], $_SERVER['RELEASE_VERSION']);
    }
}
