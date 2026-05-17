<?php

declare(strict_types=1);

namespace Sunnynath\LaravelReleaseManager\Sources;

use Illuminate\Contracts\Config\Repository as ConfigRepository;
use InvalidArgumentException;
use Sunnynath\LaravelReleaseManager\Contracts\VersionSource;
use Sunnynath\LaravelReleaseManager\Services\GitRepository;
use Sunnynath\LaravelReleaseManager\Services\VersionComparator;
use Sunnynath\LaravelReleaseManager\Support\Package;
use Sunnynath\LaravelReleaseManager\ValueObjects\Version;

final readonly class GitTagVersionSource implements VersionSource
{
    public function __construct(
        private ConfigRepository $config,
        private GitRepository $git,
        private VersionComparator $comparator,
    ) {}

    public function resolve(): ?Version
    {
        $latest = null;

        foreach ($this->tags() as $tag) {
            $version = $this->versionFromTag($tag);

            if ($version === null) {
                continue;
            }

            if ($latest === null || $this->comparator->isGreaterThan($version, $latest)) {
                $latest = $version;
            }
        }

        return $latest;
    }

    /**
     * @return list<string>
     */
    private function tags(): array
    {
        $tags = $this->git->tags($this->tagPattern());

        if ($this->includeUnprefixed() && $this->tagPrefix() !== '') {
            $tags = [
                ...$tags,
                ...$this->git->tags('*.*.*'),
            ];
        }

        return array_values(array_unique($tags));
    }

    private function versionFromTag(string $tag): ?Version
    {
        $prefix = $this->tagPrefix();

        if ($prefix !== '' && str_starts_with($tag, $prefix)) {
            return $this->parseOrNull(substr($tag, strlen($prefix)));
        }

        if ($this->includeUnprefixed()) {
            return $this->parseOrNull($tag);
        }

        return null;
    }

    private function parseOrNull(string $version): ?Version
    {
        try {
            return Version::parse($version);
        } catch (InvalidArgumentException) {
            return null;
        }
    }

    private function tagPattern(): string
    {
        return (string) $this->config->get(Package::CONFIG.'.sources.git.tag_pattern', 'v*');
    }

    private function tagPrefix(): string
    {
        return (string) $this->config->get(Package::CONFIG.'.sources.git.tag_prefix', 'v');
    }

    private function includeUnprefixed(): bool
    {
        return filter_var(
            $this->config->get(Package::CONFIG.'.sources.git.include_unprefixed', true),
            FILTER_VALIDATE_BOOLEAN
        );
    }
}
