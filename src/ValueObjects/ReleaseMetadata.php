<?php

declare(strict_types=1);

namespace Sunnynath\LaravelReleaseManager\ValueObjects;

final readonly class ReleaseMetadata
{
    public function __construct(
        private Version $version,
        private ?string $buildNumber = null,
        private ?string $commitHash = null,
        private ?string $branch = null,
        private ?string $environment = null,
        private ReleaseChannel $channel = ReleaseChannel::Stable,
        private ?string $changelogUrl = null,
    ) {}

    /**
     * @param  array{
     *     version?: string|Version,
     *     build_number?: null|string|int,
     *     commit_hash?: null|string,
     *     branch?: null|string,
     *     environment?: null|string,
     *     channel?: null|string|ReleaseChannel,
     *     changelog_url?: null|string
     * }  $metadata
     */
    public static function fromArray(array $metadata): self
    {
        $version = $metadata['version'] ?? '0.1.0';

        return new self(
            $version instanceof Version ? $version : Version::parse((string) $version),
            self::nullableString($metadata['build_number'] ?? null),
            self::nullableString($metadata['commit_hash'] ?? null),
            self::nullableString($metadata['branch'] ?? null),
            self::nullableString($metadata['environment'] ?? null),
            self::normalizeChannel($metadata['channel'] ?? null),
            self::nullableString($metadata['changelog_url'] ?? null),
        );
    }

    public function version(): Version
    {
        return $this->version;
    }

    public function buildNumber(): ?string
    {
        return $this->buildNumber;
    }

    public function commitHash(): ?string
    {
        return $this->commitHash;
    }

    public function branch(): ?string
    {
        return $this->branch;
    }

    public function environment(): ?string
    {
        return $this->environment;
    }

    public function channel(): ReleaseChannel
    {
        return $this->channel;
    }

    public function changelogUrl(): ?string
    {
        return $this->changelogUrl;
    }

    /**
     * @return array{
     *     version: string,
     *     build_number: null|string,
     *     commit_hash: null|string,
     *     branch: null|string,
     *     environment: null|string,
     *     channel: string,
     *     changelog_url: null|string
     * }
     */
    public function toArray(): array
    {
        return [
            'version' => (string) $this->version,
            'build_number' => $this->buildNumber,
            'commit_hash' => $this->commitHash,
            'branch' => $this->branch,
            'environment' => $this->environment,
            'channel' => $this->channel->value,
            'changelog_url' => $this->changelogUrl,
        ];
    }

    private static function normalizeChannel(mixed $value): ReleaseChannel
    {
        if ($value instanceof ReleaseChannel) {
            return $value;
        }

        return ReleaseChannel::fromNullable(self::nullableString($value));
    }

    private static function nullableString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
