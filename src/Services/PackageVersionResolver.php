<?php

declare(strict_types=1);

namespace Sunnynath\LaravelReleaseManager\Services;

use Composer\InstalledVersions;
use Sunnynath\LaravelReleaseManager\Support\Package;
use Throwable;

final class PackageVersionResolver
{
    public function resolve(): string
    {
        try {
            $version = InstalledVersions::getPrettyVersion(Package::NAME);

            if (is_string($version) && trim($version) !== '' && ! str_contains($version, 'no-version-set')) {
                return $version;
            }
        } catch (Throwable) {
            //
        }

        return Package::VERSION;
    }
}
