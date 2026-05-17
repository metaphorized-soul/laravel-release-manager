<?php

declare(strict_types=1);

namespace Sunnynath\LaravelReleaseManager\Services;

use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Sunnynath\LaravelReleaseManager\Support\Package;

final readonly class AboutReleaseData
{
    public function __construct(
        private ConfigRepository $config,
        private ReleaseManager $releaseManager,
        private CompatibilityManager $compatibility,
        private PackageVersionResolver $packageVersion,
    ) {}

    /**
     * @return array<string, string>
     */
    public function __invoke(): array
    {
        $metadata = $this->releaseManager->metadata();
        $minimumClientVersion = $this->compatibility->minimumClientVersion();

        return [
            'Package' => Package::NAME,
            'Package Version' => $this->packageVersion->resolve(),
            'Application Version' => (string) $metadata->version(),
            'Release Channel' => $metadata->channel()->value,
            'Build Number' => $metadata->buildNumber() ?? 'n/a',
            'Commit Hash' => $metadata->commitHash() ?? 'n/a',
            'Branch' => $metadata->branch() ?? 'n/a',
            'Compatibility Minimum' => $minimumClientVersion === null ? 'n/a' : (string) $minimumClientVersion,
            'Cache Enabled' => $this->enabled(Package::CONFIG.'.cache.enabled') ? 'yes' : 'no',
            'Metadata Endpoint' => $this->enabled(Package::CONFIG.'.http.endpoint.enabled') ? 'enabled' : 'disabled',
        ];
    }

    private function enabled(string $key): bool
    {
        return filter_var($this->config->get($key, false), FILTER_VALIDATE_BOOLEAN);
    }
}
