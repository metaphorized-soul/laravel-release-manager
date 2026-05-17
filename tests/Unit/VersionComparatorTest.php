<?php

declare(strict_types=1);

namespace Sunnynath\LaravelReleaseManager\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Sunnynath\LaravelReleaseManager\Services\VersionComparator;

final class VersionComparatorTest extends TestCase
{
    public function test_it_compares_versions_using_semantic_version_precedence(): void
    {
        $comparator = new VersionComparator();

        $this->assertTrue($comparator->isGreaterThan('1.0.0', '1.0.0-rc.1'));
        $this->assertTrue($comparator->isGreaterThanOrEqualTo('1.0.0', '1.0.0'));
        $this->assertTrue($comparator->isLessThan('1.0.0-alpha.1', '1.0.0-alpha.beta'));
        $this->assertTrue($comparator->isLessThanOrEqualTo('1.0.0-alpha.1', '1.0.0-alpha.1'));
        $this->assertTrue($comparator->isGreaterThan('2.0.0', '1.9.9'));
        $this->assertTrue($comparator->equals('1.0.0+build.1', '1.0.0+build.2'));
        $this->assertTrue($comparator->satisfiesMinimum('2.0.0', '1.9.9'));
    }

    public function test_it_compares_huge_numeric_pre_release_identifiers_without_integer_casting(): void
    {
        $comparator = new VersionComparator();

        $this->assertTrue($comparator->isGreaterThan(
            '1.0.0-alpha.1000000000000000000000',
            '1.0.0-alpha.999999999999999999999',
        ));
    }
}
