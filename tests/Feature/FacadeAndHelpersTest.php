<?php

declare(strict_types=1);

namespace Sunnynath\LaravelReleaseManager\Tests\Feature;

use Illuminate\Support\Facades\Blade;
use Sunnynath\LaravelReleaseManager\Facades\Release;
use Sunnynath\LaravelReleaseManager\Tests\TestCase;
use Sunnynath\LaravelReleaseManager\ValueObjects\ReleaseMetadata;
use Sunnynath\LaravelReleaseManager\ValueObjects\Version;

final class FacadeAndHelpersTest extends TestCase
{
    public function test_facade_returns_configured_release_version(): void
    {
        $version = Release::version();

        $this->assertInstanceOf(Version::class, $version);
        $this->assertSame('1.2.3', (string) $version);
    }

    public function test_helpers_return_release_metadata(): void
    {
        $metadata = release_metadata();

        $this->assertSame('1.2.3', release_version());
        $this->assertInstanceOf(ReleaseMetadata::class, $metadata);
        $this->assertSame([
            'version' => '1.2.3',
            'build_number' => '42',
            'commit_hash' => 'abc1234',
            'branch' => 'main',
            'environment' => 'testing',
            'channel' => 'stable',
            'changelog_url' => null,
        ], $metadata->toArray());
    }

    public function test_blade_directive_renders_application_version(): void
    {
        $this->assertSame('1.2.3', Blade::render('@appVersion'));
    }
}
