<?php

declare(strict_types=1);

namespace Sunnynath\LaravelReleaseManager\Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Sunnynath\LaravelReleaseManager\Tests\Concerns\CreatesGitRepositories;
use Sunnynath\LaravelReleaseManager\Tests\TestCase;

final class ReleaseTagCommandTest extends TestCase
{
    use CreatesGitRepositories;

    public function test_release_tag_previews_by_default(): void
    {
        $repository = $this->createGitRepository();

        $this->app['config']->set('release-manager.sources.git.repository_path', $repository);

        $exitCode = Artisan::call('release:tag', ['version' => '1.2.3', '--json' => true]);
        $payload = json_decode(Artisan::output(), true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame(0, $exitCode);
        $this->assertTrue($payload['dry_run']);
        $this->assertFalse($payload['created']);
        $this->assertSame('', $this->git($repository, ['tag', '--list', 'v1.2.3']));
    }

    public function test_release_tag_can_create_lightweight_tag(): void
    {
        $repository = $this->createGitRepository();

        $this->app['config']->set('release-manager.sources.git.repository_path', $repository);

        $exitCode = Artisan::call('release:tag', [
            'version' => '1.2.3',
            '--create' => true,
            '--lightweight' => true,
            '--json' => true,
        ]);
        $payload = json_decode(Artisan::output(), true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame(0, $exitCode);
        $this->assertFalse($payload['dry_run']);
        $this->assertTrue($payload['created']);
        $this->assertSame('v1.2.3', $this->git($repository, ['tag', '--list', 'v1.2.3']));
    }

    public function test_release_tag_fails_when_create_and_dry_run_are_combined(): void
    {
        $repository = $this->createGitRepository();

        $this->app['config']->set('release-manager.sources.git.repository_path', $repository);

        $exitCode = Artisan::call('release:tag', [
            'version' => '1.2.3',
            '--create' => true,
            '--dry-run' => true,
            '--json' => true,
        ]);
        $payload = json_decode(Artisan::output(), true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame(1, $exitCode);
        $this->assertSame('error', $payload['status']);
        $this->assertSame('Options --create and --dry-run cannot be used together.', $payload['message']);
    }

    public function test_release_tag_ci_outputs_machine_readable_json(): void
    {
        $repository = $this->createGitRepository();

        $this->app['config']->set('release-manager.sources.git.repository_path', $repository);

        $exitCode = Artisan::call('release:tag', [
            'version' => '1.2.3',
            '--ci' => true,
        ]);
        $payload = json_decode(Artisan::output(), true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame(0, $exitCode);
        $this->assertSame('ok', $payload['status']);
        $this->assertSame('v1.2.3', $payload['tag']);
        $this->assertTrue($payload['dry_run']);
    }
}
