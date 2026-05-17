<?php

declare(strict_types=1);

namespace Sunnynath\LaravelReleaseManager\Tests\Feature;

use Sunnynath\LaravelReleaseManager\Services\CompatibilityManager;
use Sunnynath\LaravelReleaseManager\Tests\TestCase;

final class CompatibilityManagerTest extends TestCase
{
    public function test_client_is_compatible_when_it_satisfies_minimum_version(): void
    {
        $this->app['config']->set('release-manager.compatibility.minimum_client_version', '2.0.0');
        $this->app['config']->set('release-manager.channel', 'beta');
        $this->app['config']->set('release-manager.changelog_url', 'https://example.com/changelog');

        $result = $this->compatibility()->check('2.1.0');

        $this->assertTrue($result->compatible());
        $this->assertSame([
            'compatible' => true,
            'reason' => null,
            'message' => null,
            'client_version' => '2.1.0',
            'minimum_client_version' => '2.0.0',
            'app_version' => '1.2.3',
            'channel' => 'beta',
            'changelog_url' => 'https://example.com/changelog',
        ], $result->toArray());
    }

    public function test_client_is_incompatible_when_below_minimum_version(): void
    {
        $this->app['config']->set('release-manager.compatibility.minimum_client_version', '2.0.0');

        $result = $this->compatibility()->check('1.9.9');

        $this->assertTrue($result->incompatible());
        $this->assertSame('minimum_version_not_satisfied', $result->reason());
        $this->assertSame('1.9.9', $result->toArray()['client_version']);
        $this->assertSame('2.0.0', $result->toArray()['minimum_client_version']);
    }

    public function test_missing_client_version_is_incompatible_by_default(): void
    {
        $this->app['config']->set('release-manager.compatibility.minimum_client_version', '2.0.0');

        $result = $this->compatibility()->check(null);

        $this->assertTrue($result->incompatible());
        $this->assertSame('missing_client_version', $result->reason());
    }

    public function test_missing_client_version_can_be_allowed(): void
    {
        $this->app['config']->set('release-manager.compatibility.minimum_client_version', '2.0.0');
        $this->app['config']->set('release-manager.compatibility.allow_missing_client_version', true);

        $result = $this->compatibility()->check(null);

        $this->assertTrue($result->compatible());
        $this->assertNull($result->reason());
    }

    public function test_invalid_client_version_returns_structured_incompatibility(): void
    {
        $this->app['config']->set('release-manager.compatibility.minimum_client_version', '2.0.0');

        $result = $this->compatibility()->check('not-semver');

        $this->assertTrue($result->incompatible());
        $this->assertSame('invalid_client_version', $result->reason());
        $this->assertSame('Client version must be a valid Semantic Version.', $result->toArray()['message']);
    }

    public function test_compatibility_can_be_disabled(): void
    {
        $this->app['config']->set('release-manager.compatibility.enabled', false);
        $this->app['config']->set('release-manager.compatibility.minimum_client_version', '2.0.0');

        $result = $this->compatibility()->check('1.0.0');

        $this->assertTrue($result->compatible());
    }

    private function compatibility(): CompatibilityManager
    {
        return $this->app->make(CompatibilityManager::class);
    }
}
