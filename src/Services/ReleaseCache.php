<?php

declare(strict_types=1);

namespace Sunnynath\LaravelReleaseManager\Services;

use Closure;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Sunnynath\LaravelReleaseManager\Support\Package;
use Sunnynath\LaravelReleaseManager\ValueObjects\ReleaseMetadata;
use Sunnynath\LaravelReleaseManager\ValueObjects\Version;

final readonly class ReleaseCache
{
    public function __construct(
        private ConfigRepository $config,
        private CacheRepository $cache,
    ) {}

    /**
     * @param  Closure(): Version  $resolver
     */
    public function version(Closure $resolver): Version
    {
        if (! $this->enabled()) {
            return $resolver();
        }

        $version = $this->cache->remember(
            $this->key('version'),
            $this->ttl(),
            static fn (): string => (string) $resolver(),
        );

        return $version instanceof Version ? $version : Version::parse((string) $version);
    }

    /**
     * @param  Closure(): ReleaseMetadata  $resolver
     */
    public function metadata(Closure $resolver): ReleaseMetadata
    {
        if (! $this->enabled()) {
            return $resolver();
        }

        $metadata = $this->cache->remember(
            $this->key('metadata'),
            $this->ttl(),
            static fn (): array => $resolver()->toArray(),
        );

        return $metadata instanceof ReleaseMetadata ? $metadata : ReleaseMetadata::fromArray((array) $metadata);
    }

    public function forget(): void
    {
        $this->cache->forget($this->key('version'));
        $this->cache->forget($this->key('metadata'));
    }

    private function enabled(): bool
    {
        return filter_var($this->config->get(Package::CONFIG.'.cache.enabled', true), FILTER_VALIDATE_BOOLEAN);
    }

    private function ttl(): int
    {
        return max(1, (int) $this->config->get(Package::CONFIG.'.cache.ttl', 300));
    }

    private function key(string $name): string
    {
        $prefix = trim((string) $this->config->get(Package::CONFIG.'.cache.key_prefix', 'release-manager'), ':');

        return ($prefix === '' ? 'release-manager' : $prefix).':'.$name;
    }
}
