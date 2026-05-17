<?php

declare(strict_types=1);

namespace Sunnynath\LaravelReleaseManager\Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Sunnynath\LaravelReleaseManager\Tests\Concerns\CreatesGitRepositories;
use Sunnynath\LaravelReleaseManager\Tests\TestCase;

final class ReleaseSyncCommandTest extends TestCase
{
    use CreatesGitRepositories;

    public function test_release_sync_writes_latest_git_tag_version_to_file(): void
    {
        $repository = $this->createGitRepository();
        $path = __DIR__.'/../Fixtures/runtime/synced-version.txt';
        @unlink($path);

        $this->git($repository, ['tag', 'v1.0.0']);
        $this->git($repository, ['tag', 'v1.4.0']);

        $this->app['config']->set('release-manager.sources.git.repository_path', $repository);
        $this->app['config']->set('release-manager.automation.version_file', $path);

        $exitCode = Artisan::call('release:sync', ['--json' => true]);
        $payload = json_decode(Artisan::output(), true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame(0, $exitCode);
        $this->assertSame('1.4.0', $payload['version']);
        $this->assertSame('1.4.0', trim((string) file_get_contents($path)));
    }

    public function test_release_sync_dry_run_does_not_require_configured_version_file_path(): void
    {
        $repository = $this->createGitRepository();

        $this->git($repository, ['tag', 'v1.4.0']);

        $this->app['config']->set('release-manager.sources.git.repository_path', $repository);
        $this->app['config']->set('release-manager.automation.version_file', null);
        $this->app['config']->set('release-manager.sources.file.path', null);

        $exitCode = Artisan::call('release:sync', ['--dry-run' => true, '--json' => true]);
        $payload = json_decode(Artisan::output(), true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame(0, $exitCode);
        $this->assertSame('1.4.0', $payload['version']);
        $this->assertNull($payload['path']);
        $this->assertTrue($payload['dry_run']);
    }

    public function test_release_sync_ci_outputs_machine_readable_json(): void
    {
        $repository = $this->createGitRepository();
        $path = __DIR__.'/../Fixtures/runtime/synced-ci-version.txt';
        @unlink($path);

        $this->git($repository, ['tag', 'v1.4.0']);

        $this->app['config']->set('release-manager.sources.git.repository_path', $repository);
        $this->app['config']->set('release-manager.automation.version_file', $path);

        $exitCode = Artisan::call('release:sync', ['--ci' => true]);
        $payload = json_decode(Artisan::output(), true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame(0, $exitCode);
        $this->assertSame('ok', $payload['status']);
        $this->assertSame('1.4.0', $payload['version']);
    }
}
