<?php

declare(strict_types=1);

namespace Sunnynath\LaravelReleaseManager\Tests\Feature;

use Sunnynath\LaravelReleaseManager\Tests\TestCase;

final class EnsureCompatibleClientMiddlewareTest extends TestCase
{
    public function test_incompatible_client_receives_structured_json_response(): void
    {
        $this->app['config']->set('release-manager.compatibility.minimum_client_version', '2.0.0');
        $this->app['config']->set('release-manager.changelog_url', 'https://example.com/changelog');

        $this->app['router']
            ->get('/compatibility-test', static fn () => response()->json(['ok' => true]))
            ->middleware('release.compatible');

        $this
            ->getJson('/compatibility-test', ['X-Client-Version' => '1.9.9'])
            ->assertStatus(426)
            ->assertJsonPath('error.code', 'incompatible_client')
            ->assertJsonPath('error.details.compatible', false)
            ->assertJsonPath('error.details.reason', 'minimum_version_not_satisfied')
            ->assertJsonPath('error.details.client_version', '1.9.9')
            ->assertJsonPath('error.details.minimum_client_version', '2.0.0')
            ->assertJsonPath('error.details.app_version', '1.2.3')
            ->assertJsonPath('error.details.channel', 'stable')
            ->assertJsonPath('error.details.changelog_url', 'https://example.com/changelog');
    }

    public function test_compatible_client_reaches_route(): void
    {
        $this->app['config']->set('release-manager.compatibility.minimum_client_version', '2.0.0');

        $this->app['router']
            ->get('/compatibility-pass-test', static fn () => response()->json(['ok' => true]))
            ->middleware('release.compatible');

        $this
            ->getJson('/compatibility-pass-test', ['X-Client-Version' => '2.0.0'])
            ->assertOk()
            ->assertJsonPath('ok', true);
    }

    public function test_custom_client_version_header_is_supported(): void
    {
        $this->app['config']->set('release-manager.compatibility.minimum_client_version', '2.0.0');
        $this->app['config']->set('release-manager.compatibility.client_version_header', 'X-Mobile-Version');

        $this->app['router']
            ->get('/compatibility-custom-header-test', static fn () => response()->json(['ok' => true]))
            ->middleware('release.compatible');

        $this
            ->getJson('/compatibility-custom-header-test', ['X-Mobile-Version' => '2.1.0'])
            ->assertOk()
            ->assertJsonPath('ok', true);
    }
}
