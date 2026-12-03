<?php

namespace App\Providers;

use App\Models\User;
use App\Services\AccessControl\UserPermissionCacheService;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($this->app->environment('production')) {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }

        $this->loadDriverMigrations();

        Gate::before(function ($user, string $ability): ?bool {
            if (! $user instanceof User) {
                return null;
            }

            return app(UserPermissionCacheService::class)->hasPermission($user, $ability)
                ? true
                : null;
        });
    }

    /**
     * Load database-specific migrations based on the active connection driver.
     */
    private function loadDriverMigrations(): void
    {
        $connection = config('database.default');
        $driver = config("database.connections.{$connection}.driver");

        $driverMap = [
            'sqlite' => 'sqlite',
            'mysql' => 'mysql',
            'mariadb' => 'mariadb',
            'sqlsrv' => 'sqlserver',
        ];

        $folder = $driverMap[$driver] ?? null;

        if ($folder !== null) {
            $path = database_path("migrations/{$folder}");

            if (is_dir($path)) {
                $this->loadMigrationsFrom($path);
            }
        }
    }
}
