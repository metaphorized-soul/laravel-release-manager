<?php

declare(strict_types=1);

use Sunnynath\LaravelReleaseManager\Facades\Release;
use Sunnynath\LaravelReleaseManager\ValueObjects\ReleaseMetadata;

if (! function_exists('release_version')) {
    function release_version(): string
    {
        return (string) Release::version();
    }
}

if (! function_exists('release_metadata')) {
    function release_metadata(): ReleaseMetadata
    {
        return Release::metadata();
    }
}
