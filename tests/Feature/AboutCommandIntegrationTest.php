<?php

declare(strict_types=1);

namespace Sunnynath\LaravelReleaseManager\Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Sunnynath\LaravelReleaseManager\Tests\TestCase;

final class AboutCommandIntegrationTest extends TestCase
{
    public function test_about_command_includes_release_manager_information(): void
    {
        $exitCode = Artisan::call('about', ['--json' => true]);
        $payload = json_decode(Artisan::output(), true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame(0, $exitCode);
        $this->assertArrayHasKey('laravel_release_manager', $payload);
        $this->assertSame('sunnynath/laravel-release-manager', $payload['laravel_release_manager']['package']);
        $this->assertNotSame('', $payload['laravel_release_manager']['package_version']);
        $this->assertSame('1.2.3', $payload['laravel_release_manager']['application_version']);
        $this->assertSame('stable', $payload['laravel_release_manager']['release_channel']);
        $this->assertSame('yes', $payload['laravel_release_manager']['cache_enabled']);
    }
}
