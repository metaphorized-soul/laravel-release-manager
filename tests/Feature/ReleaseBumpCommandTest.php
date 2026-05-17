<?php

declare(strict_types=1);

namespace Sunnynath\LaravelReleaseManager\Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Sunnynath\LaravelReleaseManager\Tests\TestCase;

final class ReleaseBumpCommandTest extends TestCase
{
    public function test_release_bump_writes_next_patch_version_to_file(): void
    {
        $path = __DIR__.'/../Fixtures/runtime/bump-version.txt';
        @unlink($path);

        $this->app['config']->set('release-manager.version', '1.2.3');
        $this->app['config']->set('release-manager.automation.version_file', $path);

        $exitCode = Artisan::call('release:bump', ['part' => 'patch', '--json' => true]);
        $payload = json_decode(Artisan::output(), true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame(0, $exitCode);
        $this->assertSame('ok', $payload['status']);
        $this->assertSame('1.2.4', $payload['next_version']);
        $this->assertSame('1.2.4', trim((string) file_get_contents($path)));
    }

    public function test_release_bump_dry_run_does_not_write_file(): void
    {
        $path = __DIR__.'/../Fixtures/runtime/bump-dry-run-version.txt';
        @unlink($path);

        $this->app['config']->set('release-manager.version', '1.2.3');
        $this->app['config']->set('release-manager.automation.version_file', $path);

        $exitCode = Artisan::call('release:bump', [
            'part' => 'minor',
            '--pre-release' => 'beta.1',
            '--dry-run' => true,
            '--json' => true,
        ]);
        $payload = json_decode(Artisan::output(), true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame(0, $exitCode);
        $this->assertSame('1.3.0-beta.1', $payload['next_version']);
        $this->assertFileDoesNotExist($path);
    }

    public function test_release_bump_dry_run_does_not_require_configured_version_file_path(): void
    {
        $this->app['config']->set('release-manager.version', '1.2.3');
        $this->app['config']->set('release-manager.automation.version_file', null);
        $this->app['config']->set('release-manager.sources.file.path', null);

        $exitCode = Artisan::call('release:bump', [
            'part' => 'patch',
            '--dry-run' => true,
            '--json' => true,
        ]);
        $payload = json_decode(Artisan::output(), true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame(0, $exitCode);
        $this->assertSame('1.2.4', $payload['next_version']);
        $this->assertNull($payload['path']);
        $this->assertTrue($payload['dry_run']);
    }

    public function test_release_bump_ci_outputs_machine_readable_json(): void
    {
        $path = __DIR__.'/../Fixtures/runtime/bump-ci-version.txt';
        @unlink($path);

        $this->app['config']->set('release-manager.version', '1.2.3');
        $this->app['config']->set('release-manager.automation.version_file', $path);

        $exitCode = Artisan::call('release:bump', ['part' => 'patch', '--ci' => true]);
        $payload = json_decode(Artisan::output(), true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame(0, $exitCode);
        $this->assertSame('ok', $payload['status']);
        $this->assertSame('1.2.4', $payload['next_version']);
    }
}
