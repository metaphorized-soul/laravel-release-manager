<?php

declare(strict_types=1);

namespace Sunnynath\LaravelReleaseManager\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Sunnynath\LaravelReleaseManager\Services\PackageVersionResolver;

final class PackageVersionResolverTest extends TestCase
{
    public function test_it_resolves_a_non_empty_package_version(): void
    {
        $version = (new PackageVersionResolver())->resolve();

        $this->assertNotSame('', $version);
        $this->assertNotSame('1.0.0+no-version-set', $version);
    }

}
