<?php

namespace App\Providers;

use App\Http\Middleware\EnsurePlatformAdmin;
use App\Http\Middleware\EnsureTenantUser;
use App\Support\AutoMigrate;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;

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
        // Livewire replays only a fixed list of the original route's middleware
        // on its /livewire/update requests; make the permission check part of it.
        Livewire::addPersistentMiddleware([
            EnsurePlatformAdmin::class,
            EnsureTenantUser::class,
            PermissionMiddleware::class,
            RoleMiddleware::class,
            RoleOrPermissionMiddleware::class,
        ]);

        // Hostinger deploys with one click and no shell: apply new migrations on the
        // first web request after a deploy (see App\Support\AutoMigrate).
        if (! $this->app->runningInConsole() && ! $this->app->runningUnitTests() && class_exists(AutoMigrate::class)) {
            AutoMigrate::runIfNeeded();
        }
    }
}
