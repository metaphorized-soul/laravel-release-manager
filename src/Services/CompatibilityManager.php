<?php

declare(strict_types=1);

namespace Sunnynath\LaravelReleaseManager\Services;

use Illuminate\Contracts\Config\Repository as ConfigRepository;
use InvalidArgumentException;
use Sunnynath\LaravelReleaseManager\Support\Package;
use Sunnynath\LaravelReleaseManager\ValueObjects\CompatibilityResult;
use Sunnynath\LaravelReleaseManager\ValueObjects\Version;

final readonly class CompatibilityManager
{
    public function __construct(
        private ConfigRepository $config,
        private ReleaseManager $releaseManager,
        private VersionComparator $comparator,
    ) {}

    public function check(null|string|Version $clientVersion): CompatibilityResult
    {
        $metadata = $this->releaseManager->metadata();
        $minimum = $this->minimumClientVersion();

        if (! $this->enabled() || $minimum === null) {
            try {
                $client = $this->normalizeClientVersion($clientVersion);
            } catch (InvalidArgumentException) {
                $client = null;
            }

            return new CompatibilityResult(
                true,
                $client,
                $minimum,
                $metadata->version(),
                $metadata->channel(),
                changelogUrl: $metadata->changelogUrl(),
            );
        }

        if ($clientVersion === null || trim((string) $clientVersion) === '') {
            return new CompatibilityResult(
                $this->allowMissingClientVersion(),
                null,
                $minimum,
                $metadata->version(),
                $metadata->channel(),
                $this->allowMissingClientVersion() ? null : 'missing_client_version',
                $this->allowMissingClientVersion() ? null : $this->message(),
                $metadata->changelogUrl(),
            );
        }

        try {
            $client = $this->normalizeClientVersion($clientVersion);
        } catch (InvalidArgumentException) {
            return new CompatibilityResult(
                false,
                null,
                $minimum,
                $metadata->version(),
                $metadata->channel(),
                'invalid_client_version',
                'Client version must be a valid Semantic Version.',
                $metadata->changelogUrl(),
            );
        }

        if (! $this->comparator->satisfiesMinimum($client, $minimum)) {
            return new CompatibilityResult(
                false,
                $client,
                $minimum,
                $metadata->version(),
                $metadata->channel(),
                'minimum_version_not_satisfied',
                $this->message(),
                $metadata->changelogUrl(),
            );
        }

        return new CompatibilityResult(
            true,
            $client,
            $minimum,
            $metadata->version(),
            $metadata->channel(),
            changelogUrl: $metadata->changelogUrl(),
        );
    }

    public function minimumClientVersion(): ?Version
    {
        $version = $this->config->get(Package::CONFIG.'.compatibility.minimum_client_version');

        if ($version instanceof Version) {
            return $version;
        }

        if ($version === null || trim((string) $version) === '') {
            return null;
        }

        return Version::parse((string) $version);
    }

    public function clientVersionHeader(): string
    {
        $header = trim((string) $this->config->get(Package::CONFIG.'.compatibility.client_version_header', 'X-Client-Version'));

        return $header === '' ? 'X-Client-Version' : $header;
    }

    public function incompatibleStatus(): int
    {
        $status = (int) $this->config->get(Package::CONFIG.'.compatibility.incompatible_status', 426);

        return $status >= 400 && $status <= 499 ? $status : 426;
    }

    private function normalizeClientVersion(null|string|Version $clientVersion): ?Version
    {
        if ($clientVersion instanceof Version || $clientVersion === null || trim((string) $clientVersion) === '') {
            return $clientVersion instanceof Version ? $clientVersion : null;
        }

        return Version::parse((string) $clientVersion);
    }

    private function enabled(): bool
    {
        return filter_var($this->config->get(Package::CONFIG.'.compatibility.enabled', true), FILTER_VALIDATE_BOOLEAN);
    }

    private function allowMissingClientVersion(): bool
    {
        return filter_var(
            $this->config->get(Package::CONFIG.'.compatibility.allow_missing_client_version', false),
            FILTER_VALIDATE_BOOLEAN
        );
    }

    private function message(): string
    {
        $message = trim((string) $this->config->get(
            Package::CONFIG.'.compatibility.message',
            'Client version is no longer supported.',
        ));

        return $message === '' ? 'Client version is no longer supported.' : $message;
    }
}
