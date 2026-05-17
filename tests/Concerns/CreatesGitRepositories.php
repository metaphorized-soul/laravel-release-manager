<?php

declare(strict_types=1);

namespace Sunnynath\LaravelReleaseManager\Tests\Concerns;

use RuntimeException;
use Symfony\Component\Process\Process;

trait CreatesGitRepositories
{
    protected function skipIfGitIsUnavailable(): void
    {
        $process = new Process(['git', '--version']);
        $process->run();

        if (! $process->isSuccessful()) {
            $this->markTestSkipped('Git is not available.');
        }
    }

    protected function createGitRepository(): string
    {
        $this->skipIfGitIsUnavailable();

        $path = __DIR__.'/../Fixtures/runtime/git-'.bin2hex(random_bytes(6));

        if (! mkdir($path, 0755, true) && ! is_dir($path)) {
            throw new RuntimeException(sprintf('Unable to create test Git repository [%s].', $path));
        }

        $this->git($path, ['init']);
        $this->git($path, ['config', 'user.email', 'release-manager@example.test']);
        $this->git($path, ['config', 'user.name', 'Release Manager Tests']);

        file_put_contents($path.'/README.md', 'Release manager test repository.'.PHP_EOL);

        $this->git($path, ['add', 'README.md']);
        $this->git($path, ['commit', '-m', 'Initial commit']);

        return $path;
    }

    /**
     * @param  list<string>  $arguments
     */
    protected function git(string $repository, array $arguments): string
    {
        $process = new Process(array_merge(['git', '-C', $repository], $arguments));
        $process->run();

        if (! $process->isSuccessful()) {
            throw new RuntimeException(trim($process->getErrorOutput()) ?: 'Git command failed.');
        }

        return trim($process->getOutput());
    }
}
