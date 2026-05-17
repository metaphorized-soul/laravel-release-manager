<?php

declare(strict_types=1);

namespace Sunnynath\LaravelReleaseManager;

use Illuminate\Foundation\Console\AboutCommand;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Sunnynath\LaravelReleaseManager\Console\Commands\ReleaseBumpCommand;
use Sunnynath\LaravelReleaseManager\Console\Commands\ReleaseDoctorCommand;
use Sunnynath\LaravelReleaseManager\Console\Commands\ReleaseShowCommand;
use Sunnynath\LaravelReleaseManager\Console\Commands\ReleaseSyncCommand;
use Sunnynath\LaravelReleaseManager\Console\Commands\ReleaseTagCommand;
use Sunnynath\LaravelReleaseManager\Http\Controllers\ReleaseMetadataController;
use Sunnynath\LaravelReleaseManager\Http\Middleware\AddReleaseHeaders;
use Sunnynath\LaravelReleaseManager\Http\Middleware\EnsureCompatibleClient;
use Sunnynath\LaravelReleaseManager\Services\AboutReleaseData;
use Sunnynath\LaravelReleaseManager\Services\CompatibilityManager;
use Sunnynath\LaravelReleaseManager\Services\GitRepository;
use Sunnynath\LaravelReleaseManager\Services\PackageVersionResolver;
use Sunnynath\LaravelReleaseManager\Services\ReleaseAuditLogger;
use Sunnynath\LaravelReleaseManager\Services\ReleaseCache;
use Sunnynath\LaravelReleaseManager\Services\ReleaseConfigValidator;
use Sunnynath\LaravelReleaseManager\Services\ReleaseVersionFile;
use Sunnynath\LaravelReleaseManager\Services\ReleaseManager;
use Sunnynath\LaravelReleaseManager\Services\VersionBumper;
use Sunnynath\LaravelReleaseManager\Services\VersionComparator;
use Sunnynath\LaravelReleaseManager\Services\VersionResolver;
use Sunnynath\LaravelReleaseManager\Sources\ConfigVersionSource;
use Sunnynath\LaravelReleaseManager\Sources\EnvVersionSource;
use Sunnynath\LaravelReleaseManager\Sources\FileVersionSource;
use Sunnynath\LaravelReleaseManager\Sources\GitTagVersionSource;
use Sunnynath\LaravelReleaseManager\Support\Package;

final class ReleaseManagerServiceProvider extends ServiceProvider
{
    private static bool $aboutRegistered = false;

    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__.'/../config/release-manager.php',
            Package::CONFIG
        );

        $this->app->singleton(EnvVersionSource::class, function (): EnvVersionSource {
            return new EnvVersionSource($this->app['config']);
        });

        $this->app->singleton(ConfigVersionSource::class, function (): ConfigVersionSource {
            return new ConfigVersionSource($this->app['config']);
        });

        $this->app->singleton(FileVersionSource::class, function (): FileVersionSource {
            return new FileVersionSource($this->app['config']);
        });

        $this->app->singleton(GitRepository::class, function (): GitRepository {
            return new GitRepository($this->app['config']);
        });

        $this->app->singleton(GitTagVersionSource::class, function (): GitTagVersionSource {
            return new GitTagVersionSource(
                $this->app['config'],
                $this->app->make(GitRepository::class),
                $this->app->make(VersionComparator::class),
            );
        });

        $this->app->singleton(VersionComparator::class);
        $this->app->singleton(VersionBumper::class);
        $this->app->singleton(ReleaseVersionFile::class);
        $this->app->singleton(CompatibilityManager::class);
        $this->app->singleton(PackageVersionResolver::class);
        $this->app->singleton(ReleaseConfigValidator::class);
        $this->app->singleton(AboutReleaseData::class);
        $this->app->singleton(ReleaseAuditLogger::class);

        $this->app->singleton(VersionResolver::class, function (): VersionResolver {
            return new VersionResolver($this->app['config'], [
                'env' => $this->app->make(EnvVersionSource::class),
                'config' => $this->app->make(ConfigVersionSource::class),
                'file' => $this->app->make(FileVersionSource::class),
                'git' => $this->app->make(GitTagVersionSource::class),
            ]);
        });

        $this->app->singleton(ReleaseCache::class, function (): ReleaseCache {
            $store = $this->app['config']->get(Package::CONFIG.'.cache.store');

            $cache = $store === null || trim((string) $store) === ''
                ? $this->app->make('cache.store')
                : $this->app->make('cache')->store((string) $store);

            return new ReleaseCache($this->app['config'], $cache);
        });

        $this->app->singleton(ReleaseManager::class, function (): ReleaseManager {
            return new ReleaseManager(
                $this->app['config'],
                $this->app->make(VersionResolver::class),
                $this->app->make(ReleaseCache::class),
            );
        });

        $this->app->alias(ReleaseManager::class, Package::CONTAINER_KEY);
    }

    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/../config/release-manager.php' => config_path('release-manager.php'),
        ], 'release-manager-config');

        Blade::directive('appVersion', static function (): string {
            return "<?php echo e(release_version()); ?>";
        });

        $this->registerAboutCommandData();

        $this->app['router']->aliasMiddleware('release.headers', AddReleaseHeaders::class);
        $this->app['router']->aliasMiddleware('release.compatible', EnsureCompatibleClient::class);

        if ($this->metadataEndpointEnabled()) {
            Route::get($this->metadataEndpointPath(), ReleaseMetadataController::class)
                ->middleware($this->metadataEndpointMiddleware())
                ->name('release-manager.metadata');
        }

        if ($this->app->runningInConsole()) {
            $this->commands([
                ReleaseBumpCommand::class,
                ReleaseDoctorCommand::class,
                ReleaseShowCommand::class,
                ReleaseSyncCommand::class,
                ReleaseTagCommand::class,
            ]);
        }
    }

    private function registerAboutCommandData(): void
    {
        if (self::$aboutRegistered || ! class_exists(AboutCommand::class)) {
            return;
        }

        AboutCommand::add('Laravel Release Manager', AboutReleaseData::class);

        self::$aboutRegistered = true;
    }

    private function metadataEndpointEnabled(): bool
    {
        return filter_var(
            $this->app['config']->get(Package::CONFIG.'.http.endpoint.enabled', false),
            FILTER_VALIDATE_BOOLEAN
        );
    }

    private function metadataEndpointPath(): string
    {
        $path = trim((string) $this->app['config']->get(Package::CONFIG.'.http.endpoint.path', 'release'), '/');

        return $path === '' ? 'release' : $path;
    }

    /**
     * @return array<int, string>
     */
    private function metadataEndpointMiddleware(): array
    {
        $middleware = $this->app['config']->get(Package::CONFIG.'.http.endpoint.middleware', []);

        if (is_string($middleware)) {
            return [$middleware];
        }

        if (! is_array($middleware)) {
            return [];
        }

        return array_values(array_filter($middleware, static fn (mixed $value): bool => is_string($value) && $value !== ''));
    }
}
