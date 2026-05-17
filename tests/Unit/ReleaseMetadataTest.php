<?php

declare(strict_types=1);

namespace Sunnynath\LaravelReleaseManager\Tests\Unit;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Sunnynath\LaravelReleaseManager\ValueObjects\ReleaseChannel;
use Sunnynath\LaravelReleaseManager\ValueObjects\ReleaseMetadata;

final class ReleaseMetadataTest extends TestCase
{
    public function test_it_carries_release_channel_and_changelog_reference(): void
    {
        $metadata = ReleaseMetadata::fromArray([
            'version' => '1.2.3-rc.1',
            'channel' => 'rc',
            'changelog_url' => 'https://example.com/changelog#1.2.3',
        ]);

        $this->assertSame(ReleaseChannel::ReleaseCandidate, $metadata->channel());
        $this->assertSame('https://example.com/changelog#1.2.3', $metadata->changelogUrl());
        $this->assertSame('rc', $metadata->toArray()['channel']);
    }

    public function test_it_rejects_unknown_release_channels(): void
    {
        $this->expectException(InvalidArgumentException::class);

        ReleaseMetadata::fromArray([
            'version' => '1.2.3',
            'channel' => 'nightly',
        ]);
    }
}
