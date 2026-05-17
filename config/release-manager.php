<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Application Release Version
    |--------------------------------------------------------------------------
    |
    | This value should follow Semantic Versioning. A leading "v" is accepted
    | and normalized away by the package's Version value object.
    |
    */
    'version' => null,

    /*
    |--------------------------------------------------------------------------
    | Version Resolution
    |--------------------------------------------------------------------------
    |
    | Sources are resolved deterministically in the order listed below. The
    | first source that returns a non-empty valid Semantic Version wins. The
    | fallback version is used only when every configured source is absent.
    |
    */
    'fallback_version' => env('RELEASE_FALLBACK_VERSION', '0.1.0'),

    'sources' => [
        'priority' => [
            'env',
            'config',
            'file',
            'git',
        ],

        'env' => [
            'key' => 'RELEASE_VERSION',
        ],

        'config' => [
            'key' => 'release-manager.version',
        ],

        'file' => [
            'path' => env('RELEASE_VERSION_FILE'),
        ],

        'git' => [
            'repository_path' => env('RELEASE_GIT_PATH', function_exists('base_path') ? base_path() : getcwd()),
            'tag_pattern' => env('RELEASE_GIT_TAG_PATTERN', 'v*'),
            'tag_prefix' => env('RELEASE_GIT_TAG_PREFIX', 'v'),
            'include_unprefixed' => env('RELEASE_GIT_INCLUDE_UNPREFIXED_TAGS', true),
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Release Automation
    |--------------------------------------------------------------------------
    |
    | These options are used by the Phase 4 Artisan release workflow commands.
    | The version file is the intentionally simple sync target for automation.
    |
    */
    'automation' => [
        'version_file' => env('RELEASE_VERSION_FILE'),
        'git_binary' => env('RELEASE_GIT_BINARY', 'git'),
        'git_timeout' => env('RELEASE_GIT_TIMEOUT', 30),
        'tag_prefix' => env('RELEASE_GIT_TAG_PREFIX', 'v'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Release Cache
    |--------------------------------------------------------------------------
    |
    | Release metadata is stable during a deployed process, so caching is
    | enabled by default. Disable this when testing source changes at runtime
    | or when an application has its own release metadata cache strategy.
    |
    */
    'cache' => [
        'enabled' => env('RELEASE_CACHE_ENABLED', true),
        'ttl' => env('RELEASE_CACHE_TTL', 300),
        'store' => env('RELEASE_CACHE_STORE'),
        'key_prefix' => 'release-manager',
    ],

    /*
    |--------------------------------------------------------------------------
    | Build Metadata
    |--------------------------------------------------------------------------
    |
    | These values are intentionally minimal in Phase 1. Later phases can add
    | source resolution, caching, headers, and automation without changing the
    | public metadata shape introduced here.
    |
    */
    'build' => [
        'number' => env('RELEASE_BUILD_NUMBER'),
        'commit' => env('RELEASE_COMMIT_HASH'),
        'branch' => env('RELEASE_BRANCH'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Release Governance
    |--------------------------------------------------------------------------
    |
    | Phase 5 compatibility governance lets APIs enforce a minimum supported
    | client version and expose release channel and changelog references.
    |
    */
    'channel' => env('RELEASE_CHANNEL', 'stable'),

    'changelog_url' => env('RELEASE_CHANGELOG_URL'),

    'compatibility' => [
        'enabled' => env('RELEASE_COMPATIBILITY_ENABLED', true),
        'minimum_client_version' => env('RELEASE_MIN_CLIENT_VERSION'),
        'client_version_header' => env('RELEASE_CLIENT_VERSION_HEADER', 'X-Client-Version'),
        'allow_missing_client_version' => env('RELEASE_ALLOW_MISSING_CLIENT_VERSION', false),
        'incompatible_status' => env('RELEASE_INCOMPATIBLE_STATUS', 426),
        'message' => 'Client version is no longer supported.',
    ],

    /*
    |--------------------------------------------------------------------------
    | Release Audit Logging
    |--------------------------------------------------------------------------
    |
    | Release-changing commands record a compact audit log entry after a real
    | write or tag operation. Dry runs are intentionally not logged.
    |
    */
    'audit' => [
        'enabled' => env('RELEASE_AUDIT_ENABLED', true),
    ],

    'environment' => env('APP_ENV', 'production'),

    /*
    |--------------------------------------------------------------------------
    | Runtime HTTP Exposure
    |--------------------------------------------------------------------------
    |
    | The middleware is opt-in and can be attached by class name or by the
    | "release.headers" route middleware alias. The metadata endpoint is
    | disabled by default because release details may be operational data.
    |
    */
    'http' => [
        'endpoint' => [
            'enabled' => env('RELEASE_METADATA_ENDPOINT_ENABLED', false),
            'path' => env('RELEASE_METADATA_ENDPOINT_PATH', 'release'),
            'middleware' => [],
        ],
    ],
];
