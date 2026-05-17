<?php

declare(strict_types=1);

namespace Sunnynath\LaravelReleaseManager\Services;

use Illuminate\Contracts\Config\Repository as ConfigRepository;
use RuntimeException;
use Sunnynath\LaravelReleaseManager\Support\Package;
use Sunnynath\LaravelReleaseManager\ValueObjects\Version;

final readonly class ReleaseVersionFile
{
    public function __construct(
        private ConfigRepository $config,
    ) {}

    public function configuredPath(?string $override = null): ?string
    {
        $path = $override
            ?? $this->config->get(Package::CONFIG.'.automation.version_file')
            ?? $this->config->get(Package::CONFIG.'.sources.file.path');

        if ($path === null || trim((string) $path) === '') {
            return null;
        }

        return $this->absolutePath((string) $path);
    }

    public function write(Version $version, ?string $override = null): string
    {
        $path = $this->configuredPath($override);

        if ($path === null) {
            throw new RuntimeException('No release version file is configured.');
        }

        $directory = dirname($path);

        if (! is_dir($directory) && ! mkdir($directory, 0755, true) && ! is_dir($directory)) {
            throw new RuntimeException(sprintf('Unable to create version file directory [%s].', $directory));
        }

        $temporaryPath = $path.'.tmp';

        if (file_put_contents($temporaryPath, (string) $version.PHP_EOL, LOCK_EX) === false) {
            throw new RuntimeException(sprintf('Unable to write temporary version file [%s].', $temporaryPath));
        }

        if (! rename($temporaryPath, $path)) {
            @unlink($temporaryPath);

            throw new RuntimeException(sprintf('Unable to replace version file [%s].', $path));
        }

        return $path;
    }

    private function absolutePath(string $path): string
    {
        $path = trim($path);

        if ($this->isAbsolutePath($path)) {
            return $path;
        }

        $basePath = function_exists('base_path') ? base_path() : (getcwd() ?: '.');

        return rtrim($basePath, DIRECTORY_SEPARATOR.'/\\').DIRECTORY_SEPARATOR.$path;
    }

    private function isAbsolutePath(string $path): bool
    {
        return str_starts_with($path, '/')
            || preg_match('/^[A-Za-z]:[\/\\\\]/', $path) === 1
            || str_starts_with($path, '\\\\');
    }
}
