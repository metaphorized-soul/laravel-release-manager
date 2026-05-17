<?php

declare(strict_types=1);

namespace Sunnynath\LaravelReleaseManager\Tests\Feature;

use Sunnynath\LaravelReleaseManager\Services\ReleaseConfigValidator;
use Sunnynath\LaravelReleaseManager\Services\VersionResolver;
use Sunnynath\LaravelReleaseManager\Tests\TestCase;

final class ReleaseConfigValidatorTest extends TestCase
{
    public function test_valid_configuration_passes_validation(): void
    {
        $this->assertTrue($this->validator()->passes());
        $this->assertSame([], $this->validator()->validate());
    }

    public function test_unknown_source_names_are_reported_by_config_validation(): void
    {
        $this->app['config']->set('release-manager.sources.priority', ['config', 'bogus']);

        $errors = $this->validator()->validate();

        $this->assertSame('release-manager.sources.priority', $errors[0]['key']);
        $this->assertSame('Unknown version source [bogus].', $errors[0]['message']);
    }

    public function test_malformed_source_priority_is_reported_and_resolver_uses_fallback(): void
    {
        $this->app['config']->set('release-manager.sources.priority', 'config');
        $this->app['config']->set('release-manager.fallback_version', '9.9.9');

        $errors = $this->validator()->validate();
        $version = $this->app->make(VersionResolver::class)->resolve();

        $this->assertSame('release-manager.sources.priority', $errors[0]['key']);
        $this->assertSame('Source priority must be an array.', $errors[0]['message']);
        $this->assertSame('9.9.9', (string) $version);
    }

    public function test_invalid_channel_is_reported(): void
    {
        $this->app['config']->set('release-manager.channel', 'nightly');

        $errors = $this->validator()->validate();

        $this->assertSame('release-manager.channel', $errors[0]['key']);
        $this->assertStringContainsString('Invalid release channel [nightly].', $errors[0]['message']);
    }

    public function test_invalid_minimum_client_version_is_reported(): void
    {
        $this->app['config']->set('release-manager.compatibility.minimum_client_version', '2.x');

        $errors = $this->validator()->validate();

        $this->assertSame('release-manager.compatibility.minimum_client_version', $errors[0]['key']);
        $this->assertStringContainsString('Invalid semantic version [2.x].', $errors[0]['message']);
    }

    public function test_automation_version_file_validation_uses_actual_write_target(): void
    {
        $this->app['config']->set('release-manager.sources.file.path', __DIR__.'/../Fixtures/VERSION');
        $this->app['config']->set('release-manager.automation.version_file', __DIR__.'/../Fixtures');

        $errors = $this->validator()->validate();

        $this->assertSame('release-manager.automation.version_file', $errors[0]['key']);
        $this->assertStringContainsString('must be a file path.', $errors[0]['message']);
    }

    public function test_automation_version_file_directory_must_be_writable_when_target_is_new(): void
    {
        $this->app['config']->set('release-manager.automation.version_file', __DIR__.'/../Fixtures/runtime/missing/NEW_VERSION');

        $errors = $this->validator()->validate();

        $this->assertSame('release-manager.automation.version_file', $errors[0]['key']);
        $this->assertStringContainsString('is not writable.', $errors[0]['message']);
    }

    private function validator(): ReleaseConfigValidator
    {
        return $this->app->make(ReleaseConfigValidator::class);
    }
}
