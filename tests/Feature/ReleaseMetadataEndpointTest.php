<?php

declare(strict_types=1);

namespace Sunnynath\LaravelReleaseManager\Tests\Feature;

use Sunnynath\LaravelReleaseManager\Tests\TestCase;

final class ReleaseMetadataEndpointTest extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('release-manager.http.endpoint.enabled', true);
        $app['config']->set('release-manager.http.endpoint.path', '_release');
    }

    public function test_optional_metadata_endpoint_returns_release_metadata(): void
    {
        $this
            ->getJson('/_release')
            ->assertOk()
            ->assertJsonPath('data.version', '1.2.3')
            ->assertJsonPath('data.build_number', '42')
            ->assertJsonPath('data.commit_hash', 'abc1234')
            ->assertJsonPath('data.branch', 'main')
            ->assertJsonPath('data.environment', 'testing')
            ->assertJsonPath('data.channel', 'stable')
            ->assertJsonPath('data.changelog_url', null);
    }
}
