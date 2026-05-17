<?php

declare(strict_types=1);

namespace Sunnynath\LaravelReleaseManager\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Sunnynath\LaravelReleaseManager\Services\ReleaseManager;
use Symfony\Component\HttpFoundation\Response;

final readonly class AddReleaseHeaders
{
    public function __construct(
        private ReleaseManager $releaseManager,
    ) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $metadata = $this->releaseManager->metadata();

        $response->headers->set('X-App-Version', (string) $metadata->version());
        $response->headers->set('X-App-Build', $metadata->buildNumber() ?? '');
        $response->headers->set('X-Git-Commit', $metadata->commitHash() ?? '');

        return $response;
    }
}
