<?php

use App\Http\Middleware\EnsurePlatformAdmin;
use App\Http\Middleware\EnsureTenantUser;
use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\PreventPageCaching;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;

// One-click deploys (Hostinger Git «Deploy») cannot run `php artisan optimize:clear`:
// if the route files are newer than a cached route list, drop the stale cache so
// new pages are found instead of answering 404.
$routeCache = __DIR__.'/cache/routes-v7.php';
if (is_file($routeCache)) {
    $routeFiles = glob(dirname(__DIR__).'/routes/*.php') ?: [];
    if ($routeFiles && max(array_map('filemtime', $routeFiles)) > filemtime($routeCache)) {
        @unlink($routeCache);
    }
}

// One-click deploys (hPanel Git) can leave the project without its .env (it is never in
// GitHub: it holds the database password). Then look for this app's .env where it may
// still be: ../jadpro.env (a copy kept outside the project survives every deploy), a
// backup next to it, or the previous install's folder. Only a JadPro .env is accepted.
require_once __DIR__.'/../app/Support/EnvLocator.php'; // by path: works even with an outdated autoloader
$envFile = \App\Support\EnvLocator::find(dirname(__DIR__));

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            SetLocale::class,
            EnsureUserIsActive::class,
            PreventPageCaching::class,
            SecurityHeaders::class,
        ]);

        // A password change (by the user or by the owner in Team) signs out every
        // other session of that account, on every device.
        $middleware->authenticateSessions();

        // The center's public sign-up form can be shown on the center's own domain, so it
        // cannot carry this app's CSRF cookie; it is protected by a signed form instead
        // (see PublicSiteController::register).
        $middleware->validateCsrfTokens(except: ['site/*/register']);

        // Hostinger serves the site through its own proxy/CDN: trust the forwarded
        // headers so Laravel sees the real https scheme and the visitor's real IP
        // (the login rate-limit is per IP — behind a proxy every visitor shared one).
        $middleware->trustProxies(at: '*');

        $middleware->alias([
            'platform-admin' => EnsurePlatformAdmin::class,
            'tenant-user' => EnsureTenantUser::class,
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();

if ($envFile !== null) {
    $app->useEnvironmentPath(dirname($envFile));
    $app->loadEnvironmentFrom(basename($envFile));
}

return $app;
