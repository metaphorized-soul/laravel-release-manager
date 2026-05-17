<?php

declare(strict_types=1);

namespace Sunnynath\LaravelReleaseManager\Contracts;

use Sunnynath\LaravelReleaseManager\ValueObjects\Version;

interface VersionSource
{
    public function resolve(): ?Version;
}
