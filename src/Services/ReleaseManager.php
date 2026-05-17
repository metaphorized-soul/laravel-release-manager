<?php

declare(strict_types=1);

namespace Sunnynath\LaravelReleaseManager\Services;

use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Sunnynath\LaravelReleaseManager\Support\Package;
use Sunnynath\LaravelReleaseManager\ValueObjects\ReleaseMetadata;
use Sunnynath\LaravelReleaseManager\ValueObjects\Version;

final class ReleaseManager
{
    public function __construct(
        private readonly ConfigRepository $config,
        private readonly VersionResolver $versionResolver,
        private readonly ReleaseCache $cache,
    ) {}

    public function version(): Version
    {
        return $this->cache->version(fn (): Version => $this->versionResolver->resolve());
    }

    public function metadata(): ReleaseMetadata
    {
        return $this->cache->metadata(fn (): ReleaseMetadata => ReleaseMetadata::fromArray([
            'version' => $this->version(),
            'build_number' => $this->config->get(Package::CONFIG.'.build.number'),
            'commit_hash' => $this->config->get(Package::CONFIG.'.build.commit'),
            'branch' => $this->config->get(Package::CONFIG.'.build.branch'),
            'environment' => $this->config->get(Package::CONFIG.'.environment'),
            'channel' => $this->config->get(Package::CONFIG.'.channel', 'stable'),
            'changelog_url' => $this->config->get(Package::CONFIG.'.changelog_url'),
        ]));
    }
}
