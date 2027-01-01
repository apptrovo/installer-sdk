<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * ============================================================
 *  AppTrovo Installed-Check Middleware
 * ============================================================
 *
 *  Ensures the web installer has been run before allowing access
 *  to the application. License verification happens ONCE during
 *  /install; there is no runtime re-verification with the API
 *  and no offline grace period.
 *
 *  Registration in bootstrap/app.php (Laravel 11+):
 *
 *      ->withMiddleware(function (Middleware $middleware) {
 *          $middleware->alias([
 *              'license' => \App\Http\Middleware\CheckLicenseMiddleware::class,
 *          ]);
 *      })
 *
 *  Usage in routes:
 *
 *      Route::middleware('license')->group(function () {
 *          // Protected routes
 *      });
 *
 *  @version 2.0.0
 */
class CheckLicenseMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('install*')) {
            return $next($request);
        }

        if (!file_exists(storage_path('installed'))) {
            return redirect('/install');
        }

        return $next($request);
    }
}
