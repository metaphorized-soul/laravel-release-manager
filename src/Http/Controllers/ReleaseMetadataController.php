<?php

declare(strict_types=1);

namespace Sunnynath\LaravelReleaseManager\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Sunnynath\LaravelReleaseManager\Services\ReleaseManager;

final readonly class ReleaseMetadataController
{
    public function __construct(
        private ReleaseManager $releaseManager,
    ) {}

    public function __invoke(): JsonResponse
    {
        return new JsonResponse([
            'data' => $this->releaseManager->metadata()->toArray(),
        ]);
    }
}
