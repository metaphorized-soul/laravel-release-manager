<?php

declare(strict_types=1);

namespace Sunnynath\LaravelReleaseManager\ValueObjects;

use InvalidArgumentException;

final readonly class Version
{
    private const SEMVER_PATTERN = '/^v?(0|[1-9]\d*)\.(0|[1-9]\d*)\.(0|[1-9]\d*)(?:-([0-9A-Za-z-]+(?:\.[0-9A-Za-z-]+)*))?(?:\+([0-9A-Za-z-]+(?:\.[0-9A-Za-z-]+)*))?$/';

    public function __construct(
        private int $major,
        private int $minor,
        private int $patch,
        private ?string $preRelease = null,
        private ?string $buildMetadata = null,
    ) {
        if ($major < 0 || $minor < 0 || $patch < 0) {
            throw new InvalidArgumentException('Version segments must be non-negative integers.');
        }

        $this->guardPreRelease($preRelease);
        $this->guardBuildMetadata($buildMetadata);
    }

    public static function parse(string $version): self
    {
        $normalized = trim($version);

        if ($normalized === '') {
            throw new InvalidArgumentException('Version string cannot be empty.');
        }

        if (! preg_match(self::SEMVER_PATTERN, $normalized, $matches)) {
            throw new InvalidArgumentException(sprintf('Invalid semantic version [%s].', $version));
        }

        return new self(
            (int) $matches[1],
            (int) $matches[2],
            (int) $matches[3],
            self::optionalIdentifier($matches[4] ?? null),
            self::optionalIdentifier($matches[5] ?? null),
        );
    }

    public static function fromString(string $version): self
    {
        return self::parse($version);
    }

    public function major(): int
    {
        return $this->major;
    }

    public function minor(): int
    {
        return $this->minor;
    }

    public function patch(): int
    {
        return $this->patch;
    }

    public function preRelease(): ?string
    {
        return $this->preRelease;
    }

    public function buildMetadata(): ?string
    {
        return $this->buildMetadata;
    }

    public function isPreRelease(): bool
    {
        return $this->preRelease !== null;
    }

    public function __toString(): string
    {
        $version = sprintf('%d.%d.%d', $this->major, $this->minor, $this->patch);

        if ($this->preRelease !== null) {
            $version .= '-'.$this->preRelease;
        }

        if ($this->buildMetadata !== null) {
            $version .= '+'.$this->buildMetadata;
        }

        return $version;
    }

    private function guardPreRelease(?string $preRelease): void
    {
        if ($preRelease === null) {
            return;
        }

        if ($preRelease === '' || ! preg_match('/^[0-9A-Za-z-]+(?:\.[0-9A-Za-z-]+)*$/', $preRelease)) {
            throw new InvalidArgumentException('Pre-release identifiers must be valid SemVer identifiers.');
        }

        foreach (explode('.', $preRelease) as $identifier) {
            if (ctype_digit($identifier) && strlen($identifier) > 1 && str_starts_with($identifier, '0')) {
                throw new InvalidArgumentException('Numeric pre-release identifiers must not contain leading zeroes.');
            }
        }
    }

    private static function optionalIdentifier(?string $identifier): ?string
    {
        return $identifier === null || $identifier === '' ? null : $identifier;
    }

    private function guardBuildMetadata(?string $buildMetadata): void
    {
        if ($buildMetadata === null) {
            return;
        }

        if ($buildMetadata === '' || ! preg_match('/^[0-9A-Za-z-]+(?:\.[0-9A-Za-z-]+)*$/', $buildMetadata)) {
            throw new InvalidArgumentException('Build metadata identifiers must be valid SemVer identifiers.');
        }
    }
}
