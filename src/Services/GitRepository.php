<?php

declare(strict_types=1);

namespace Sunnynath\LaravelReleaseManager\Services;

use Illuminate\Contracts\Config\Repository as ConfigRepository;
use RuntimeException;
use Sunnynath\LaravelReleaseManager\Support\Package;
use Symfony\Component\Process\Process;

final readonly class GitRepository
{
    public function __construct(
        private ConfigRepository $config,
    ) {}

    public function isAvailable(): bool
    {
        return $this->run(['--version'])->isSuccessful();
    }

    public function isRepository(): bool
    {
        $process = $this->run(['-C', $this->repositoryPath(), 'rev-parse', '--is-inside-work-tree']);

        return $process->isSuccessful() && trim($process->getOutput()) === 'true';
    }

    /**
     * @return list<string>
     */
    public function tags(string $pattern): array
    {
        if (! $this->isRepository()) {
            return [];
        }

        $process = $this->run(['-C', $this->repositoryPath(), 'tag', '--list', $pattern]);

        if (! $process->isSuccessful()) {
            return [];
        }

        return array_values(array_filter(
            array_map('trim', preg_split('/\R/', $process->getOutput()) ?: []),
            static fn (string $tag): bool => $tag !== ''
        ));
    }

    public function tagExists(string $tag): bool
    {
        if (! $this->isRepository()) {
            return false;
        }

        $process = $this->run(['-C', $this->repositoryPath(), 'rev-parse', '--verify', '--quiet', 'refs/tags/'.$tag]);

        return $process->isSuccessful();
    }

    public function createTag(string $tag, ?string $message = null, bool $lightweight = false, bool $force = false): void
    {
        $command = ['-C', $this->repositoryPath(), 'tag'];

        if ($force) {
            $command[] = '--force';
        }

        if (! $lightweight) {
            $command[] = '--annotate';
            $command[] = $tag;
            $command[] = '--message';
            $command[] = $message ?: 'Release '.$tag;
        } else {
            $command[] = $tag;
        }

        $process = $this->run($command);

        if (! $process->isSuccessful()) {
            throw new RuntimeException(trim($process->getErrorOutput()) ?: sprintf('Unable to create Git tag [%s].', $tag));
        }
    }

    public function currentBranch(): ?string
    {
        if (! $this->isRepository()) {
            return null;
        }

        $process = $this->run(['-C', $this->repositoryPath(), 'rev-parse', '--abbrev-ref', 'HEAD']);

        return $process->isSuccessful() ? trim($process->getOutput()) : null;
    }

    public function currentCommit(): ?string
    {
        if (! $this->isRepository()) {
            return null;
        }

        $process = $this->run(['-C', $this->repositoryPath(), 'rev-parse', '--short', 'HEAD']);

        return $process->isSuccessful() ? trim($process->getOutput()) : null;
    }

    public function repositoryPath(): string
    {
        $path = $this->config->get(Package::CONFIG.'.sources.git.repository_path')
            ?? $this->config->get(Package::CONFIG.'.automation.repository_path')
            ?? (function_exists('base_path') ? base_path() : getcwd());

        return (string) $path;
    }

    /**
     * @param  list<string>  $arguments
     */
    private function run(array $arguments): Process
    {
        $process = new Process(
            array_merge([(string) $this->config->get(Package::CONFIG.'.automation.git_binary', 'git')], $arguments),
            null,
            null,
            null,
            max(1, (int) $this->config->get(Package::CONFIG.'.automation.git_timeout', 30)),
        );

        $process->run();

        return $process;
    }
}
