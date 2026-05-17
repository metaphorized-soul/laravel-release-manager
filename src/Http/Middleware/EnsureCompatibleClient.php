<?php

declare(strict_types=1);

namespace Sunnynath\LaravelReleaseManager\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Sunnynath\LaravelReleaseManager\Services\CompatibilityManager;
use Symfony\Component\HttpFoundation\Response;

final readonly class EnsureCompatibleClient
{
    public function __construct(
        private CompatibilityManager $compatibility,
    ) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $result = $this->compatibility->check(
            $request->headers->get($this->compatibility->clientVersionHeader()),
        );

        if ($result->compatible()) {
            return $next($request);
        }

        return new JsonResponse([
            'error' => [
                'code' => 'incompatible_client',
                'details' => $result->toArray(),
            ],
        ], $this->compatibility->incompatibleStatus());
    }
}
