<?php

declare(strict_types=1);

namespace Sunnynath\LaravelReleaseManager\Console\Commands;

use Illuminate\Console\Command;
use Throwable;
use Sunnynath\LaravelReleaseManager\Services\GitRepository;
use Sunnynath\LaravelReleaseManager\Services\ReleaseConfigValidator;
use Sunnynath\LaravelReleaseManager\Services\ReleaseManager;
use Sunnynath\LaravelReleaseManager\Services\ReleaseVersionFile;
use Sunnynath\LaravelReleaseManager\Sources\GitTagVersionSource;

final class ReleaseDoctorCommand extends Command
{
    protected $signature = 'release:doctor
        {--json : Output JSON}
        {--ci : Return a failing exit code when critical checks fail}';

    protected $description = 'Check release manager configuration and Git release automation readiness.';

    public function handle(
        ReleaseManager $releaseManager,
        GitRepository $git,
        GitTagVersionSource $gitTags,
        ReleaseVersionFile $versionFile,
        ReleaseConfigValidator $configValidator,
    ): int {
        $configErrors = $configValidator->validate();
        $resolvedVersion = $this->safeDetail(static fn (): string => (string) $releaseManager->version());
        $gitAvailable = $git->isAvailable();
        $isRepository = $git->isRepository();
        $branch = $git->currentBranch();
        $commit = $git->currentCommit();
        $latestGitTagVersion = $gitTags->resolve();

        $checks = [
            $this->check('Configuration', $configErrors === [], $configErrors === [] ? 'valid' : $this->formatConfigErrors($configErrors), true),
            $this->check('Resolved version', ! str_starts_with($resolvedVersion, 'error:'), $resolvedVersion, true),
            $this->check('Version file', $versionFile->configuredPath() !== null, $versionFile->configuredPath() ?? 'not configured', false),
            $this->check('Git binary', $gitAvailable, $gitAvailable ? 'available' : 'unavailable', false),
            $this->check('Git repository', $isRepository, $git->repositoryPath(), false),
            $this->check('Git branch', $branch !== null, $branch ?? 'unavailable', false),
            $this->check('Git commit', $commit !== null, $commit ?? 'unavailable', false),
            $this->check('Latest Git tag version', $latestGitTagVersion !== null, $latestGitTagVersion ? (string) $latestGitTagVersion : 'none found', false),
        ];

        $failed = array_values(array_filter($checks, static fn (array $check): bool => $check['status'] === 'fail'));
        $criticalFailed = array_values(array_filter($failed, static fn (array $check): bool => $check['critical']));
        $exitFailures = $this->option('ci') ? $criticalFailed : $failed;
        $status = $exitFailures === [] ? ($failed === [] ? 'ok' : 'warning') : 'error';

        if ($this->machineOutput()) {
            $this->line(json_encode([
                'status' => $status,
                'checks' => $checks,
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
        } else {
            $this->table(['Check', 'Status', 'Detail'], array_map(
                static fn (array $check): array => [$check['name'], $check['status'], $check['detail']],
                $checks,
            ));
        }

        return $exitFailures === [] ? self::SUCCESS : self::FAILURE;
    }

    /**
     * @return array{name: string, status: string, detail: string, critical: bool}
     */
    private function check(string $name, bool $passed, string $detail, bool $critical): array
    {
        return [
            'name' => $name,
            'status' => $passed ? 'ok' : 'fail',
            'detail' => $detail,
            'critical' => $critical,
        ];
    }

    /**
     * @param  callable(): string  $callback
     */
    private function safeDetail(callable $callback): string
    {
        try {
            return $callback();
        } catch (Throwable $exception) {
            return 'error: '.$exception->getMessage();
        }
    }

    /**
     * @param  list<array{key: string, message: string}>  $errors
     */
    private function formatConfigErrors(array $errors): string
    {
        return implode('; ', array_map(
            static fn (array $error): string => $error['key'].': '.$error['message'],
            $errors,
        ));
    }

    private function machineOutput(): bool
    {
        return (bool) $this->option('json') || (bool) $this->option('ci');
    }
}
