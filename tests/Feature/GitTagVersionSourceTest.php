<?php

declare(strict_types=1);

namespace Sunnynath\LaravelReleaseManager\Tests\Feature;

use Sunnynath\LaravelReleaseManager\Sources\GitTagVersionSource;
use Sunnynath\LaravelReleaseManager\Tests\Concerns\CreatesGitRepositories;
use Sunnynath\LaravelReleaseManager\Tests\TestCase;

final class GitTagVersionSourceTest extends TestCase
{
    use CreatesGitRepositories;

    public function test_it_resolves_latest_semantic_version_from_git_tags(): void
    {
        $repository = $this->createGitRepository();

        $this->git($repository, ['tag', 'v1.0.0']);
        $this->git($repository, ['tag', 'v2.0.0-beta.1']);
        $this->git($repository, ['tag', 'v1.5.0']);
        $this->git($repository, ['tag', 'not-a-version']);

        $this->app['config']->set('release-manager.sources.git.repository_path', $repository);
        $this->app['config']->set('release-manager.sources.git.tag_pattern', '*');

        $version = $this->app->make(GitTagVersionSource::class)->resolve();

        $this->assertSame('2.0.0-beta.1', (string) $version);
    }

    public function test_it_resolves_unprefixed_tags_when_enabled(): void
    {
        $repository = $this->createGitRepository();

        $this->git($repository, ['tag', '1.1.0']);

        $this->app['config']->set('release-manager.sources.git.repository_path', $repository);
        $this->app['config']->set('release-manager.sources.git.tag_pattern', 'v*');
        $this->app['config']->set('release-manager.sources.git.include_unprefixed', true);

        $version = $this->app->make(GitTagVersionSource::class)->resolve();

        $this->assertSame('1.1.0', (string) $version);
    }

    public function test_it_ignores_unprefixed_tags_when_disabled(): void
    {
        $repository = $this->createGitRepository();

        $this->git($repository, ['tag', '1.1.0']);
        $this->git($repository, ['tag', 'v1.0.0']);

        $this->app['config']->set('release-manager.sources.git.repository_path', $repository);
        $this->app['config']->set('release-manager.sources.git.tag_pattern', 'v*');
        $this->app['config']->set('release-manager.sources.git.include_unprefixed', false);

        $version = $this->app->make(GitTagVersionSource::class)->resolve();

        $this->assertSame('1.0.0', (string) $version);
    }

    public function test_it_uses_highest_version_from_mixed_prefixed_and_unprefixed_tags(): void
    {
        $repository = $this->createGitRepository();

        $this->git($repository, ['tag', 'v1.0.0']);
        $this->git($repository, ['tag', '1.1.0']);
        $this->git($repository, ['tag', 'v1.2.0']);

        $this->app['config']->set('release-manager.sources.git.repository_path', $repository);
        $this->app['config']->set('release-manager.sources.git.tag_pattern', 'v*');
        $this->app['config']->set('release-manager.sources.git.include_unprefixed', true);

        $version = $this->app->make(GitTagVersionSource::class)->resolve();

        $this->assertSame('1.2.0', (string) $version);
    }
}
