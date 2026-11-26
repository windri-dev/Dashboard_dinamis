<?php

namespace App\Providers;

use App\Services\PermissionService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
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
        // Force HTTPS in production
        if (app()->environment('production')) {
            URL::forceScheme('https');
        }

        // Register middleware
        $this->registerMiddleware();

        // Register observers for audit trail
        $this->registerObservers();

        /** @var PermissionService $permissionService */
        $permissionService = app(PermissionService::class);

        // Standardized Global View Composer (Optimized)
        // Only apply to authenticated routes to avoid composition on login page
        View::composer(['dashboard.*', 'settings.*', 'partials.*'], function ($view) use ($permissionService) {
            if (Auth::check()) {
                $user = Auth::user();
                if ($user) {
                    [$permissions, $isSuperAdmin] = $permissionService->getUserPermissions($user);

                    $view->with([
                        'userRoleId' => $user->role_id,
                        'isSuperAdmin' => $isSuperAdmin,
                        'userPermissions' => $permissions,
                    ]);
                }
            }
        });

        // Dynamic API Rate Limiting
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(120)->by($request->user()?->id ?: $request->ip());
        });

        RateLimiter::for('dynamic_api', function (Request $request) {
            // We can add logic here to fetch limit from ApiEndpoint model if needed,
            // but for now we'll set a safe default.
            return Limit::perMinute(60)->by($request->ip());
        });
    }

    /**
     * Register middleware for multi-tenancy
     *
     * NOTE: This method is kept for reference, but middleware should be registered
     * in bootstrap/app.php using the middleware group configuration instead.
     * This approach doesn't work reliably here.
     */
    private function registerMiddleware(): void
    {
        // Middleware registration moved to bootstrap/app.php
        // See: withMiddleware() section in bootstrap/app.php
    }

    /**
     * Register observers for audit trail
     */
    private function registerObservers(): void
    {
        \App\Models\DynamicTable::observe(\App\Observers\AuditObserver::class);
        \App\Models\User::observe(\App\Observers\AuditObserver::class);
        \App\Models\Permission::observe(\App\Observers\AuditObserver::class);
        \App\Models\DynamicMenu::observe(\App\Observers\AuditObserver::class);
        \App\Models\ApiEndpoint::observe(\App\Observers\AuditObserver::class);
    }
}
