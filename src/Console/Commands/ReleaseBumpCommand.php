<?php

declare(strict_types=1);

namespace Sunnynath\LaravelReleaseManager\Console\Commands;

use Illuminate\Console\Command;
use InvalidArgumentException;
use RuntimeException;
use Sunnynath\LaravelReleaseManager\Services\ReleaseAuditLogger;
use Sunnynath\LaravelReleaseManager\Services\ReleaseCache;
use Sunnynath\LaravelReleaseManager\Services\ReleaseManager;
use Sunnynath\LaravelReleaseManager\Services\ReleaseVersionFile;
use Sunnynath\LaravelReleaseManager\Services\VersionBumper;

final class ReleaseBumpCommand extends Command
{
    protected $signature = 'release:bump
        {part=patch : Version segment to bump: major, minor, or patch}
        {--pre-release= : Optional pre-release identifier for the new version}
        {--build= : Optional build metadata for the new version}
        {--path= : Version file path to update}
        {--dry-run : Preview the bumped version without writing}
        {--json : Output JSON}
        {--ci : Use CI-friendly output and exit codes}';

    protected $description = 'Bump the application release version and write it to the configured version file.';

    public function handle(
        ReleaseManager $releaseManager,
        VersionBumper $bump,
        ReleaseVersionFile $versionFile,
        ReleaseCache $cache,
        ReleaseAuditLogger $audit,
    ): int {
        try {
            $current = $releaseManager->version();
            $next = $bump->bump(
                $current,
                strtolower((string) $this->argument('part')),
                $this->nullableOption('pre-release'),
                $this->nullableOption('build'),
            );

            $path = $versionFile->configuredPath($this->nullableOption('path'));

            if (! $this->option('dry-run')) {
                $path = $versionFile->write($next, $this->nullableOption('path'));
                $cache->forget();
                $audit->record('release.bumped', [
                    'current_version' => (string) $current,
                    'next_version' => (string) $next,
                    'path' => $path,
                ]);
            }

            $payload = [
                'current_version' => (string) $current,
                'next_version' => (string) $next,
                'path' => $path,
                'dry_run' => (bool) $this->option('dry-run'),
            ];

            return $this->succeed($payload, sprintf('Bumped release version from %s to %s.', $current, $next));
        } catch (InvalidArgumentException|RuntimeException $exception) {
            return $this->failCommand($exception->getMessage());
        }
    }

    private function nullableOption(string $key): ?string
    {
        $value = $this->option($key);

        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        return trim((string) $value);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function succeed(array $payload, string $message): int
    {
        if ($this->machineOutput()) {
            $this->line(json_encode(['status' => 'ok'] + $payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

            return self::SUCCESS;
        }

        $this->info($message);

        if ($payload['path'] !== null) {
            $this->line('Version file: '.$payload['path']);
        }

        if ($payload['dry_run']) {
            $this->warn('Dry run only. No files were changed.');
        }

        return self::SUCCESS;
    }

    private function failCommand(string $message): int
    {
        if ($this->machineOutput()) {
            $this->line(json_encode(['status' => 'error', 'message' => $message], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        } else {
            $this->error($message);
        }

        return self::FAILURE;
    }

    private function machineOutput(): bool
    {
        return (bool) $this->option('json') || (bool) $this->option('ci');
    }
}
