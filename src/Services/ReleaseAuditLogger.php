<?php

declare(strict_types=1);

namespace Sunnynath\LaravelReleaseManager\Services;

use Illuminate\Contracts\Config\Repository as ConfigRepository;
use Psr\Log\LoggerInterface;
use Sunnynath\LaravelReleaseManager\Support\Package;

final readonly class ReleaseAuditLogger
{
    public function __construct(
        private ConfigRepository $config,
        private LoggerInterface $logger,
    ) {}

    /**
     * @param  array<string, mixed>  $context
     */
    public function record(string $action, array $context): void
    {
        if (! $this->enabled()) {
            return;
        }

        $this->logger->info('Release manager action recorded.', [
            'action' => $action,
            'release' => $context,
        ]);
    }

    private function enabled(): bool
    {
        return filter_var($this->config->get(Package::CONFIG.'.audit.enabled', true), FILTER_VALIDATE_BOOLEAN);
    }
}
