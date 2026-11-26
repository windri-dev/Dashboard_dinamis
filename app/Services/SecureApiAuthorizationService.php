<?php

namespace App\Services;

use App\Models\Action;
use App\Models\DynamicTable;
use App\Models\Permission;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

/**
 * Service to handle secure API authorization with multi-tenant support
 *
 * CRITICAL SECURITY FEATURES:
 * - Company isolation (user can only access own company's tables)
 * - Deny by default for unlinked tables
 * - Requires explicit permission checking
 * - Caches results to prevent N+1 queries
 */
class SecureApiAuthorizationService
{
    /**
     * Check if user has permission to perform action on table
     *
     * CRITICAL: Implements company isolation and deny-by-default
     */
    public function checkApiAuthorization(string $table, string $action): bool
    {
        $user = Auth::user();

        // User must be authenticated and in a company
        if (! $user || ! $user->company_id || ! $user->is_active) {
            return false;
        }

        // Company must be active
        if (! $user->company->is_active) {
            return false;
        }

        // Check cache first to avoid repeated lookups
        $cacheKey = "api_auth_{$user->id}_{$table}_{$action}";
        if ($cached = Cache::get($cacheKey)) {
            return $cached;
        }

        try {
            // CRITICAL: Get table ONLY from user's company
            // This prevents Company A users from accessing Company B tables
            $dynamicTable = DynamicTable::where('name', $table)
                ->where('company_id', $user->company_id)
                ->first();

            if (! $dynamicTable) {
                Cache::put($cacheKey, false, 3600);

                return false; // Table not in this company
            }

            // CRITICAL: Deny unlinked tables by default
            // Don't allow access to tables without explicit permission assignment
            if (! $dynamicTable->menu_id) {
                Cache::put($cacheKey, false, 3600);

                return false;
            }

            // Get the action model
            $actionModel = Action::where('slug', $action)->first();
            if (! $actionModel) {
                Cache::put($cacheKey, false, 3600);

                return false;
            }

            // Check permission in RBAC matrix
            $hasPermission = Permission::where('role_id', $user->role_id)
                ->where('company_id', $user->company_id) // CRITICAL: Also check company_id
                ->where('menu_id', $dynamicTable->menu_id)
                ->where('action_id', $actionModel->id)
                ->exists();

            // Cache the result
            Cache::put($cacheKey, $hasPermission, 3600);

            return $hasPermission;
        } catch (\Exception $e) {
            \Log::error('API Authorization check failed: '.$e->getMessage());

            return false; // Fail securely
        }
    }

    /**
     * Get dynamic table with company isolation
     * Safe method that respects company boundaries
     */
    public function getTableForCurrentCompany(string $tableName)
    {
        return DynamicTable::where('table_name', $tableName)
            ->where('company_id', Auth::user()->company_id)
            ->first();
    }

    /**
     * Invalidate authorization cache for user
     */
    public function invalidateCache($userId): void
    {
        // In real implementation, use cache tags to invalidate all auth caches
        // For now, the cache TTL will expire it
    }
}
