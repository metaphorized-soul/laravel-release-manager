<?php

declare(strict_types=1);

namespace Sunnynath\LaravelReleaseManager\Sources;

use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Sunnynath\LaravelReleaseManager\Contracts\VersionSource;
use Sunnynath\LaravelReleaseManager\Support\Package;
use Sunnynath\LaravelReleaseManager\ValueObjects\Version;

final readonly class ConfigVersionSource implements VersionSource
{
    public function __construct(
        private ConfigRepository $config,
    ) {}

    public function resolve(): ?Version
    {
        $key = $this->configuredKey();

        if ($key === '') {
            return null;
        }

        $value = $this->config->get($key);

        if ($value instanceof Version) {
            return $value;
        }

        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        return Version::parse((string) $value);
    }

    private function configuredKey(): string
    {
        $key = $this->config->get(Package::CONFIG.'.sources.config.key', Package::CONFIG.'.version');

        return trim((string) $key);
    }
}
