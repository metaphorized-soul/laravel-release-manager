<?php

declare(strict_types=1);

namespace Sunnynath\LaravelReleaseManager\Console\Commands;

use Illuminate\Console\Command;
use Sunnynath\LaravelReleaseManager\Services\ReleaseManager;

final class ReleaseShowCommand extends Command
{
    protected $signature = 'release:show {--json : Output release metadata as JSON}';

    protected $description = 'Display the current application release metadata.';

    public function handle(ReleaseManager $releaseManager): int
    {
        $metadata = $releaseManager->metadata();

        if ($this->option('json')) {
            $this->line(json_encode($metadata->toArray(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

            return self::SUCCESS;
        }

        $this->info('Application Release');

        $this->table(['Field', 'Value'], [
            ['Version', (string) $metadata->version()],
            ['Build', $metadata->buildNumber() ?? 'n/a'],
            ['Commit', $metadata->commitHash() ?? 'n/a'],
            ['Branch', $metadata->branch() ?? 'n/a'],
            ['Environment', $metadata->environment() ?? 'n/a'],
            ['Channel', $metadata->channel()->value],
            ['Changelog', $metadata->changelogUrl() ?? 'n/a'],
        ]);

        return self::SUCCESS;
    }
}
