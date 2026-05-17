<?php

declare(strict_types=1);

namespace Sunnynath\LaravelReleaseManager\Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Sunnynath\LaravelReleaseManager\Tests\Concerns\CreatesGitRepositories;
use Sunnynath\LaravelReleaseManager\Tests\TestCase;

final class ReleaseDoctorCommandTest extends TestCase
{
    use CreatesGitRepositories;

    public function test_release_doctor_reports_release_automation_readiness(): void
    {
        $repository = $this->createGitRepository();
        $path = __DIR__.'/../Fixtures/runtime/doctor-version.txt';

        file_put_contents($path, '1.0.0'.PHP_EOL);
        $this->git($repository, ['tag', 'v1.0.0']);

        $this->app['config']->set('release-manager.sources.git.repository_path', $repository);
        $this->app['config']->set('release-manager.automation.version_file', $path);

        $exitCode = Artisan::call('release:doctor', ['--json' => true]);
        $payload = json_decode(Artisan::output(), true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame(0, $exitCode);
        $this->assertSame('ok', $payload['status']);
        $this->assertCount(8, $payload['checks']);
    }

    public function test_release_doctor_reports_invalid_configuration(): void
    {
        $this->app['config']->set('release-manager.sources.priority', ['config', 'unknown']);

        $exitCode = Artisan::call('release:doctor', ['--json' => true]);
        $payload = json_decode(Artisan::output(), true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame(1, $exitCode);
        $this->assertSame('error', $payload['status']);
        $this->assertSame('Configuration', $payload['checks'][0]['name']);
        $this->assertSame('fail', $payload['checks'][0]['status']);
        $this->assertStringContainsString('Unknown version source [unknown].', $payload['checks'][0]['detail']);
    }

    public function test_release_doctor_ci_outputs_json_and_fails_only_for_critical_checks(): void
    {
        $this->app['config']->set('release-manager.sources.priority', ['config']);
        $this->app['config']->set('release-manager.automation.version_file', null);

        $exitCode = Artisan::call('release:doctor', ['--ci' => true]);
        $payload = json_decode(Artisan::output(), true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame(0, $exitCode);
        $this->assertContains($payload['status'], ['ok', 'warning']);
        $this->assertIsArray($payload['checks']);
    }

    public function test_release_doctor_ci_fails_for_critical_configuration_errors(): void
    {
        $this->app['config']->set('release-manager.sources.priority', ['config', 'unknown']);

        $exitCode = Artisan::call('release:doctor', ['--ci' => true]);
        $payload = json_decode(Artisan::output(), true, 512, JSON_THROW_ON_ERROR);

        $this->assertSame(1, $exitCode);
        $this->assertSame('error', $payload['status']);
        $this->assertTrue($payload['checks'][0]['critical']);
    }
}
