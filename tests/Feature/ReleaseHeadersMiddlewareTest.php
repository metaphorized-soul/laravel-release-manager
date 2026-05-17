<?php

declare(strict_types=1);

namespace Sunnynath\LaravelReleaseManager\Tests\Feature;

use Sunnynath\LaravelReleaseManager\Tests\TestCase;

final class ReleaseHeadersMiddlewareTest extends TestCase
{
    public function test_middleware_adds_release_headers(): void
    {
        $this->app['router']
            ->get('/headers-test', static fn () => response('ok'))
            ->middleware('release.headers');

        $this
            ->get('/headers-test')
            ->assertOk()
            ->assertHeader('X-App-Version', '1.2.3')
            ->assertHeader('X-App-Build', '42')
            ->assertHeader('X-Git-Commit', 'abc1234');
    }
}
