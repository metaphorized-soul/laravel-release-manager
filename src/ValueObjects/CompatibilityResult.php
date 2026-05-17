<?php

declare(strict_types=1);

namespace Sunnynath\LaravelReleaseManager\ValueObjects;

final readonly class CompatibilityResult
{
    public function __construct(
        private bool $compatible,
        private ?Version $clientVersion,
        private ?Version $minimumClientVersion,
        private Version $applicationVersion,
        private ReleaseChannel $channel,
        private ?string $reason = null,
        private ?string $message = null,
        private ?string $changelogUrl = null,
    ) {}

    public function compatible(): bool
    {
        return $this->compatible;
    }

    public function incompatible(): bool
    {
        return ! $this->compatible;
    }

    public function clientVersion(): ?Version
    {
        return $this->clientVersion;
    }

    public function minimumClientVersion(): ?Version
    {
        return $this->minimumClientVersion;
    }

    public function applicationVersion(): Version
    {
        return $this->applicationVersion;
    }

    public function channel(): ReleaseChannel
    {
        return $this->channel;
    }

    public function reason(): ?string
    {
        return $this->reason;
    }

    /**
     * @return array{
     *     compatible: bool,
     *     reason: null|string,
     *     message: null|string,
     *     client_version: null|string,
     *     minimum_client_version: null|string,
     *     app_version: string,
     *     channel: string,
     *     changelog_url: null|string
     * }
     */
    public function toArray(): array
    {
        return [
            'compatible' => $this->compatible,
            'reason' => $this->reason,
            'message' => $this->message,
            'client_version' => $this->clientVersion === null ? null : (string) $this->clientVersion,
            'minimum_client_version' => $this->minimumClientVersion === null ? null : (string) $this->minimumClientVersion,
            'app_version' => (string) $this->applicationVersion,
            'channel' => $this->channel->value,
            'changelog_url' => $this->changelogUrl,
        ];
    }
}
