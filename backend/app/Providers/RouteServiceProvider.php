<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    /**
     * This namespace is applied to controller routes.
     *
     * In Laravel 9+, this is optional, but keeping it explicit
     * avoids surprises and makes route resolution obvious.
     */
    protected $namespace = 'App\\Http\\Controllers';

    /**
     * Define the routes for the application.
     *
     * IMPORTANT:
     * If this file is empty, Laravel loads ZERO routes.
     * That means /api/login, /api/profile, etc. will never exist.
     */
    public function boot(): void
    {
        parent::boot();

        $this->routes(function () {

            /*
            |--------------------------------------------------------------------------
            | API Routes
            |--------------------------------------------------------------------------
            | These routes are stateless and automatically prefixed with /api
            | Example: Route::post('/login') => POST /api/login
            */
            Route::middleware('api')
                ->prefix('api')
                ->group(base_path('routes/api.php'));

            /*
            |--------------------------------------------------------------------------
            | Web Routes
            |--------------------------------------------------------------------------
            | These routes receive session state, CSRF protection, etc.
            */
            Route::middleware('web')
                ->group(base_path('routes/web.php'));
        });
    }
}
