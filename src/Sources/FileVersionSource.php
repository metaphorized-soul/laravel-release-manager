<?php

declare(strict_types=1);

namespace Sunnynath\LaravelReleaseManager\Sources;

use Illuminate\Contracts\Config\Repository as ConfigRepository;
use RuntimeException;
use Sunnynath\LaravelReleaseManager\Contracts\VersionSource;
use Sunnynath\LaravelReleaseManager\Support\Package;
use Sunnynath\LaravelReleaseManager\ValueObjects\Version;

final readonly class FileVersionSource implements VersionSource
{
    public function __construct(
        private ConfigRepository $config,
    ) {}

    public function resolve(): ?Version
    {
        $path = $this->configuredPath();

        if ($path === null || $path === '') {
            return null;
        }

        if (! is_file($path)) {
            return null;
        }

        if (! is_readable($path)) {
            throw new RuntimeException(sprintf('Version file [%s] is not readable.', $path));
        }

        $contents = file_get_contents($path);

        if ($contents === false || trim($contents) === '') {
            return null;
        }

        return Version::parse(trim($contents));
    }

    private function configuredPath(): ?string
    {
        $path = $this->config->get(Package::CONFIG.'.sources.file.path');

        if ($path === null) {
            return null;
        }

        return trim((string) $path);
    }
}
