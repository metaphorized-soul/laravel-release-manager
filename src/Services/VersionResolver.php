<?php

declare(strict_types=1);

namespace Sunnynath\LaravelReleaseManager\Services;

use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Sunnynath\LaravelReleaseManager\Contracts\VersionSource;
use Sunnynath\LaravelReleaseManager\Support\Package;
use Sunnynath\LaravelReleaseManager\ValueObjects\Version;

final readonly class VersionResolver
{
    /**
     * @param  array<string, VersionSource>  $sources
     */
    public function __construct(
        private ConfigRepository $config,
        private array $sources,
    ) {}

    public function resolve(): Version
    {
        foreach ($this->priority() as $sourceName) {
            $source = $this->sources[$sourceName] ?? null;

            if (! $source instanceof VersionSource) {
                continue;
            }

            $version = $source->resolve();

            if ($version instanceof Version) {
                return $version;
            }
        }

        return Version::parse((string) $this->config->get(Package::CONFIG.'.fallback_version', '0.1.0'));
    }

    /**
     * @return list<string>
     */
    private function priority(): array
    {
        $priority = $this->config->get(Package::CONFIG.'.sources.priority', ['env', 'config', 'file']);

        if (! is_array($priority)) {
            return [];
        }

        $sources = [];

        foreach ($priority as $sourceName) {
            $sourceName = trim((string) $sourceName);

            if ($sourceName !== '') {
                $sources[] = $sourceName;
            }
        }

        return $sources;
    }
}
