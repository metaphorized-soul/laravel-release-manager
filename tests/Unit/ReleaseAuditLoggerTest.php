<?php

declare(strict_types=1);

namespace Sunnynath\LaravelReleaseManager\Tests\Unit;

use Illuminate\Config\Repository;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Sunnynath\LaravelReleaseManager\Services\ReleaseAuditLogger;

final class ReleaseAuditLoggerTest extends TestCase
{
    public function test_it_records_release_actions_when_enabled(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger
            ->expects($this->once())
            ->method('info')
            ->with('Release manager action recorded.', [
                'action' => 'release.bumped',
                'release' => ['next_version' => '1.2.4'],
            ]);

        $audit = new ReleaseAuditLogger(new Repository([
            'release-manager' => ['audit' => ['enabled' => true]],
        ]), $logger);

        $audit->record('release.bumped', ['next_version' => '1.2.4']);
    }

    public function test_it_skips_release_actions_when_disabled(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->never())->method('info');

        $audit = new ReleaseAuditLogger(new Repository([
            'release-manager' => ['audit' => ['enabled' => false]],
        ]), $logger);

        $audit->record('release.bumped', ['next_version' => '1.2.4']);
    }
}
