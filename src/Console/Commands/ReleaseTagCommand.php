<?php

declare(strict_types=1);

namespace Sunnynath\LaravelReleaseManager\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Contracts\Config\Repository as ConfigRepository;
use InvalidArgumentException;
use RuntimeException;
use Sunnynath\LaravelReleaseManager\Services\GitRepository;
use Sunnynath\LaravelReleaseManager\Services\ReleaseAuditLogger;
use Sunnynath\LaravelReleaseManager\Services\ReleaseManager;
use Sunnynath\LaravelReleaseManager\Support\Package;
use Sunnynath\LaravelReleaseManager\ValueObjects\Version;

final class ReleaseTagCommand extends Command
{
    protected $signature = 'release:tag
        {version? : Version to tag. Defaults to the resolved release version}
        {--prefix= : Git tag prefix override}
        {--message= : Annotated tag message}
        {--lightweight : Create a lightweight tag instead of an annotated tag}
        {--force : Replace an existing tag}
        {--create : Actually create the Git tag}
        {--dry-run : Preview without creating the Git tag}
        {--json : Output JSON}
        {--ci : Use CI-friendly output and exit codes}';

    protected $description = 'Preview or create a Git tag for the application release version.';

    public function handle(
        ReleaseManager $releaseManager,
        GitRepository $git,
        ConfigRepository $config,
        ReleaseAuditLogger $audit,
    ): int {
        try {
            if ($this->option('create') && $this->option('dry-run')) {
                return $this->failCommand('Options --create and --dry-run cannot be used together.');
            }

            if (! $git->isRepository()) {
                return $this->failCommand('Configured release Git path is not a repository.');
            }

            $version = $this->argument('version') === null
                ? $releaseManager->version()
                : Version::parse((string) $this->argument('version'));

            $tag = $this->tagPrefix($config).(string) $version;
            $dryRun = ! $this->option('create') || (bool) $this->option('dry-run');

            if ($git->tagExists($tag) && ! $this->option('force')) {
                return $this->failCommand(sprintf('Git tag [%s] already exists. Use --force to replace it.', $tag));
            }

            if (! $dryRun) {
                $git->createTag(
                    $tag,
                    $this->nullableOption('message'),
                    (bool) $this->option('lightweight'),
                    (bool) $this->option('force'),
                );
                $audit->record('release.tagged', [
                    'version' => (string) $version,
                    'tag' => $tag,
                    'lightweight' => (bool) $this->option('lightweight'),
                    'force' => (bool) $this->option('force'),
                ]);
            }

            $payload = [
                'version' => (string) $version,
                'tag' => $tag,
                'dry_run' => $dryRun,
                'created' => ! $dryRun,
            ];

            return $this->succeed($payload, $dryRun ? 'Git tag preview complete.' : sprintf('Created Git tag [%s].', $tag));
        } catch (InvalidArgumentException|RuntimeException $exception) {
            return $this->failCommand($exception->getMessage());
        }
    }

    private function tagPrefix(ConfigRepository $config): string
    {
        $option = $this->option('prefix');

        if ($option !== null) {
            return (string) $option;
        }

        return (string) $config->get(Package::CONFIG.'.automation.tag_prefix', 'v');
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
        $this->line('Tag: '.$payload['tag']);

        if ($payload['dry_run']) {
            $this->warn('Dry run only. Pass --create to create the tag.');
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
