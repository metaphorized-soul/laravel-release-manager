<?php

declare(strict_types=1);

namespace Sunnynath\LaravelReleaseManager\Tests\Unit;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Sunnynath\LaravelReleaseManager\ValueObjects\Version;

final class VersionTest extends TestCase
{
    public function test_it_parses_semantic_versions(): void
    {
        $version = Version::parse('1.2.3-beta.1+build.5');

        $this->assertSame(1, $version->major());
        $this->assertSame(2, $version->minor());
        $this->assertSame(3, $version->patch());
        $this->assertSame('beta.1', $version->preRelease());
        $this->assertSame('build.5', $version->buildMetadata());
        $this->assertSame('1.2.3-beta.1+build.5', (string) $version);
    }

    public function test_it_normalizes_a_leading_v_prefix(): void
    {
        $this->assertSame('2.0.1', (string) Version::parse('v2.0.1'));
    }

    public function test_it_parses_build_metadata_without_pre_release(): void
    {
        $version = Version::parse('1.2.3+build.5');

        $this->assertNull($version->preRelease());
        $this->assertSame('build.5', $version->buildMetadata());
        $this->assertSame('1.2.3+build.5', (string) $version);
    }

    public function test_it_rejects_invalid_semantic_versions(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Version::parse('1.02.3');
    }

    public function test_it_rejects_pre_release_numeric_identifiers_with_leading_zeroes(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Version::parse('1.2.3-alpha.01');
    }
}
