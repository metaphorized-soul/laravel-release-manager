<?php

declare(strict_types=1);

namespace Sunnynath\LaravelReleaseManager\Services;

use Sunnynath\LaravelReleaseManager\ValueObjects\Version;

final class VersionComparator
{
    public function compare(Version|string $left, Version|string $right): int
    {
        $left = $this->toVersion($left);
        $right = $this->toVersion($right);

        foreach (['major', 'minor', 'patch'] as $segment) {
            $comparison = $left->{$segment}() <=> $right->{$segment}();

            if ($comparison !== 0) {
                return $comparison;
            }
        }

        return $this->comparePreRelease($left->preRelease(), $right->preRelease());
    }

    public function isGreaterThan(Version|string $left, Version|string $right): bool
    {
        return $this->compare($left, $right) > 0;
    }

    public function isGreaterThanOrEqualTo(Version|string $left, Version|string $right): bool
    {
        return $this->compare($left, $right) >= 0;
    }

    public function isLessThan(Version|string $left, Version|string $right): bool
    {
        return $this->compare($left, $right) < 0;
    }

    public function isLessThanOrEqualTo(Version|string $left, Version|string $right): bool
    {
        return $this->compare($left, $right) <= 0;
    }

    public function equals(Version|string $left, Version|string $right): bool
    {
        return $this->compare($left, $right) === 0;
    }

    public function satisfiesMinimum(Version|string $version, Version|string $minimum): bool
    {
        return $this->isGreaterThanOrEqualTo($version, $minimum);
    }

    private function toVersion(Version|string $version): Version
    {
        return $version instanceof Version ? $version : Version::parse($version);
    }

    private function comparePreRelease(?string $left, ?string $right): int
    {
        if ($left === null && $right === null) {
            return 0;
        }

        if ($left === null) {
            return 1;
        }

        if ($right === null) {
            return -1;
        }

        $leftIdentifiers = explode('.', $left);
        $rightIdentifiers = explode('.', $right);
        $length = max(count($leftIdentifiers), count($rightIdentifiers));

        for ($index = 0; $index < $length; $index++) {
            if (! array_key_exists($index, $leftIdentifiers)) {
                return -1;
            }

            if (! array_key_exists($index, $rightIdentifiers)) {
                return 1;
            }

            $comparison = $this->compareIdentifier($leftIdentifiers[$index], $rightIdentifiers[$index]);

            if ($comparison !== 0) {
                return $comparison;
            }
        }

        return 0;
    }

    private function compareIdentifier(string $left, string $right): int
    {
        $leftIsNumeric = ctype_digit($left);
        $rightIsNumeric = ctype_digit($right);

        if ($leftIsNumeric && $rightIsNumeric) {
            return $this->compareNumericStrings($left, $right);
        }

        if ($leftIsNumeric) {
            return -1;
        }

        if ($rightIsNumeric) {
            return 1;
        }

        return $left <=> $right;
    }

    private function compareNumericStrings(string $left, string $right): int
    {
        $left = ltrim($left, '0');
        $right = ltrim($right, '0');

        $left = $left === '' ? '0' : $left;
        $right = $right === '' ? '0' : $right;

        $lengthComparison = strlen($left) <=> strlen($right);

        if ($lengthComparison !== 0) {
            return $lengthComparison;
        }

        return $left <=> $right;
    }
}
