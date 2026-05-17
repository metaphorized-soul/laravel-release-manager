<?php

declare(strict_types=1);

namespace Sunnynath\LaravelReleaseManager\Facades;

use Illuminate\Support\Facades\Facade;
use Sunnynath\LaravelReleaseManager\Support\Package;

/**
 * @method static \Sunnynath\LaravelReleaseManager\ValueObjects\Version version()
 * @method static \Sunnynath\LaravelReleaseManager\ValueObjects\ReleaseMetadata metadata()
 */
final class Release extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return Package::CONTAINER_KEY;
    }
}
