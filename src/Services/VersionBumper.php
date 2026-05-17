<?php

declare(strict_types=1);

namespace Sunnynath\LaravelReleaseManager\Services;

use InvalidArgumentException;
use Sunnynath\LaravelReleaseManager\ValueObjects\Version;

final class VersionBumper
{
    public function bump(Version $version, string $part, ?string $preRelease = null, ?string $buildMetadata = null): Version
    {
        return match ($part) {
            'major' => new Version($version->major() + 1, 0, 0, $preRelease, $buildMetadata),
            'minor' => new Version($version->major(), $version->minor() + 1, 0, $preRelease, $buildMetadata),
            'patch' => new Version($version->major(), $version->minor(), $version->patch() + 1, $preRelease, $buildMetadata),
            default => throw new InvalidArgumentException('Version bump part must be one of: major, minor, patch.'),
        };
    }
}
