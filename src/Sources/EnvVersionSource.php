<?php

declare(strict_types=1);

namespace Sunnynath\LaravelReleaseManager\Sources;

use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Sunnynath\LaravelReleaseManager\Contracts\VersionSource;
use Sunnynath\LaravelReleaseManager\Support\Package;
use Sunnynath\LaravelReleaseManager\ValueObjects\Version;

final readonly class EnvVersionSource implements VersionSource
{
    public function __construct(
        private ConfigRepository $config,
    ) {}

    public function resolve(): ?Version
    {
        $key = $this->configuredKey();
        $value = $this->readEnvironment($key);

        if ($value === null || trim($value) === '') {
            return null;
        }

        return Version::parse($value);
    }

    private function configuredKey(): string
    {
        $key = $this->config->get(Package::CONFIG.'.sources.env.key', 'RELEASE_VERSION');

        return trim((string) $key);
    }

    private function readEnvironment(string $key): ?string
    {
        if ($key === '') {
            return null;
        }

        $value = getenv($key);

        if ($value !== false) {
            return (string) $value;
        }

        if (array_key_exists($key, $_ENV)) {
            return (string) $_ENV[$key];
        }

        if (array_key_exists($key, $_SERVER)) {
            return (string) $_SERVER[$key];
        }

        return null;
    }
}
