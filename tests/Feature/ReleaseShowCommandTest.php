<?php

declare(strict_types=1);

namespace Sunnynath\LaravelReleaseManager\Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Sunnynath\LaravelReleaseManager\Tests\TestCase;

final class ReleaseShowCommandTest extends TestCase
{
    public function test_release_show_command_outputs_metadata(): void
    {
        $exitCode = Artisan::call('release:show');
        $output = Artisan::output();

        $this->assertSame(0, $exitCode);
        $this->assertStringContainsString('Application Release', $output);
        $this->assertStringContainsString('1.2.3', $output);
        $this->assertStringContainsString('abc1234', $output);
        $this->assertStringContainsString('testing', $output);
    }

    public function test_release_show_command_can_output_json(): void
    {
        $exitCode = Artisan::call('release:show', ['--json' => true]);
        $metadata = json_decode(Artisan::output(), true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame(0, $exitCode);
        $this->assertSame('1.2.3', $metadata['version']);
        $this->assertSame('42', $metadata['build_number']);
        $this->assertSame('abc1234', $metadata['commit_hash']);
        $this->assertSame('main', $metadata['branch']);
        $this->assertSame('testing', $metadata['environment']);
        $this->assertSame('stable', $metadata['channel']);
        $this->assertNull($metadata['changelog_url']);
    }
}
