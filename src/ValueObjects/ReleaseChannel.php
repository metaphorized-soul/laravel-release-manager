<?php

declare(strict_types=1);

namespace Sunnynath\LaravelReleaseManager\ValueObjects;

use InvalidArgumentException;

enum ReleaseChannel: string
{
    case Stable = 'stable';
    case Beta = 'beta';
    case ReleaseCandidate = 'rc';

    public static function fromNullable(?string $channel): self
    {
        if ($channel === null) {
            return self::Stable;
        }

        $channel = strtolower(trim($channel));

        return self::tryFrom($channel)
            ?? throw new InvalidArgumentException(sprintf('Invalid release channel [%s]. Supported channels are stable, beta, and rc.', $channel));
    }

    public function allowsPreReleaseVersion(): bool
    {
        return $this !== self::Stable;
    }
}
