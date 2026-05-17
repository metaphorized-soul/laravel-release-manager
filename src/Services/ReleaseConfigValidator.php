<?php

declare(strict_types=1);

namespace Sunnynath\LaravelReleaseManager\Services;

use Illuminate\Contracts\Config\Repository as ConfigRepository;
use InvalidArgumentException;
use Sunnynath\LaravelReleaseManager\Support\Package;
use Sunnynath\LaravelReleaseManager\ValueObjects\ReleaseChannel;
use Sunnynath\LaravelReleaseManager\ValueObjects\Version;

final readonly class ReleaseConfigValidator
{
    /**
     * @var array<int, string>
     */
    private const KNOWN_SOURCES = ['env', 'config', 'file', 'git'];

    public function __construct(
        private ConfigRepository $config,
        private ReleaseVersionFile $versionFile,
    ) {}

    /**
     * @return list<array{key: string, message: string}>
     */
    public function validate(): array
    {
        return array_values(array_filter([
            ...$this->validateSourcePriority(),
            $this->validateVersion(Package::CONFIG.'.version', true),
            $this->validateVersion(Package::CONFIG.'.fallback_version', false),
            $this->validateVersion(Package::CONFIG.'.compatibility.minimum_client_version', true),
            $this->validateChannel(),
            $this->validateAutomationVersionFile(),
            $this->validatePositiveInteger(Package::CONFIG.'.cache.ttl'),
            $this->validatePositiveInteger(Package::CONFIG.'.automation.git_timeout'),
            $this->validateHttpMiddleware(),
        ]));
    }

    public function passes(): bool
    {
        return $this->validate() === [];
    }

    /**
     * @return list<array{key: string, message: string}>
     */
    private function validateSourcePriority(): array
    {
        $priority = $this->config->get(Package::CONFIG.'.sources.priority', []);

        if (! is_array($priority)) {
            return [[
                'key' => Package::CONFIG.'.sources.priority',
                'message' => 'Source priority must be an array.',
            ]];
        }

        $errors = [];

        foreach ($priority as $sourceName) {
            $sourceName = trim((string) $sourceName);

            if ($sourceName === '') {
                continue;
            }

            if (! in_array($sourceName, self::KNOWN_SOURCES, true)) {
                $errors[] = [
                    'key' => Package::CONFIG.'.sources.priority',
                    'message' => sprintf('Unknown version source [%s].', $sourceName),
                ];
            }
        }

        return $errors;
    }

    /**
     * @return null|array{key: string, message: string}
     */
    private function validateVersion(string $key, bool $nullable): ?array
    {
        $value = $this->config->get($key);

        if ($value === null || trim((string) $value) === '') {
            return $nullable ? null : [
                'key' => $key,
                'message' => 'A valid Semantic Version is required.',
            ];
        }

        try {
            Version::parse((string) $value);

            return null;
        } catch (InvalidArgumentException $exception) {
            return [
                'key' => $key,
                'message' => $exception->getMessage(),
            ];
        }
    }

    /**
     * @return null|array{key: string, message: string}
     */
    private function validateChannel(): ?array
    {
        try {
            $channel = $this->config->get(Package::CONFIG.'.channel', 'stable');

            ReleaseChannel::fromNullable($channel === null ? null : (string) $channel);

            return null;
        } catch (InvalidArgumentException $exception) {
            return [
                'key' => Package::CONFIG.'.channel',
                'message' => $exception->getMessage(),
            ];
        }
    }

    /**
     * @return null|array{key: string, message: string}
     */
    private function validatePositiveInteger(string $key): ?array
    {
        $value = $this->config->get($key);

        if ($value === null || filter_var($value, FILTER_VALIDATE_INT) === false || (int) $value < 1) {
            return [
                'key' => $key,
                'message' => 'Value must be a positive integer.',
            ];
        }

        return null;
    }

    /**
     * @return null|array{key: string, message: string}
     */
    private function validateAutomationVersionFile(): ?array
    {
        $path = $this->versionFile->configuredPath();

        if ($path === null) {
            return null;
        }

        if (is_dir($path)) {
            return [
                'key' => Package::CONFIG.'.automation.version_file',
                'message' => sprintf('Automation version file [%s] must be a file path.', $path),
            ];
        }

        if (is_file($path) && ! is_writable($path)) {
            return [
                'key' => Package::CONFIG.'.automation.version_file',
                'message' => sprintf('Automation version file [%s] is not writable.', $path),
            ];
        }

        if (is_file($path)) {
            return null;
        }

        $directory = dirname($path);

        if (is_dir($directory) && is_writable($directory)) {
            return null;
        }

        return [
            'key' => Package::CONFIG.'.automation.version_file',
            'message' => sprintf('Automation version file directory [%s] is not writable.', $directory),
        ];
    }

    /**
     * @return null|array{key: string, message: string}
     */
    private function validateHttpMiddleware(): ?array
    {
        $middleware = $this->config->get(Package::CONFIG.'.http.endpoint.middleware', []);

        if (is_string($middleware) || is_array($middleware)) {
            return null;
        }

        return [
            'key' => Package::CONFIG.'.http.endpoint.middleware',
            'message' => 'Endpoint middleware must be a string or array.',
        ];
    }
}
