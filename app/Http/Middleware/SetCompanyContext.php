<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SetCompanyContext
{
    /**
     * Set company context from authenticated user
     */
    public function handle(Request $request, Closure $next)
    {
        if (auth()->check()) {
            $user = auth()->user();

            // Verify user's company is active
            if ($user->company && ! $user->company->is_active) {
                auth()->logout();

                return redirect('/')
                    ->with('error', 'Your company account has been suspended.');
            }

            // Check plan is active
            if ($user->company && ! $user->company->isPlanActive()) {
                return redirect('/')
                    ->with('error', 'Your company plan has expired. Please renew your subscription.');
            }

            // Set company in container for use throughout request
            app()->bind('current_company', fn () => $user->company);
            app()->bind('company_id', fn () => $user->company_id);

            // Share with views
            view()->share('currentCompany', $user->company);
            view()->share('isCompanyOwner', $user->role_in_company === 'owner');
            view()->share('isCompanyAdmin', in_array($user->role_in_company, ['owner', 'admin']));
        }

        return $next($request);
    }
}
