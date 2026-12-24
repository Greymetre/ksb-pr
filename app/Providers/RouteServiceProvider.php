<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    /**
     * The path to the "home" route for your application.
     *
     * Typically, users are redirected here after authentication.
     *
     * @var string
     */
    public const HOME = '/dashboard';

    /**
     * Define your route model bindings, pattern filters, and other route configuration.
     *
     * @return void
     */
    public function boot()
    {
        $this->configureRateLimiting();

        $this->routes(function () {
            Route::middleware('api')
                ->prefix('api')
                ->group(base_path('routes/api.php'));

            Route::middleware('web')
                ->group(base_path('routes/web.php'));
        });
    }

    /**
     * Configure the rate limiters for the application.
     *
     * @return void
     */
    protected function configureRateLimiting()
    {
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });

        // Odoo integration (/api/v1/odoo/*, /api/v1/fieldkonnect/*): Odoo pushes one record
        // per request, so bulk syncs need far more than the default 60 a minute.
        RateLimiter::for('odoo', function (Request $request) {
            return Limit::perMinute(600)->by('odoo|' . $request->ip())->response(function (Request $request, array $headers) {
                return response()->json([
                    'success' => false,
                    'error' => ['code' => 'RATE_LIMITED', 'message' => 'Too many requests: at most 600 a minute. Retry after ' . ($headers['Retry-After'] ?? 60) . ' seconds.', 'details' => []],
                ], 429, $headers);
            });
        });
    }
}
