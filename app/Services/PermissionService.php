<?php

namespace App\Services;

use App\Models\Permission;
use App\Models\Roles;
use Illuminate\Support\Facades\Cache;

class PermissionService
{
    protected $permissionMap = null;

    protected $cacheService;

    public function __construct(CacheService $cacheService)
    {
        $this->cacheService = $cacheService;
    }

    public function getUserPermissions($user)
    {
        if (! $user) {
            return [[], false];
        }

        $isSuperAdmin = $this->isSuperAdmin($user);

        if ($isSuperAdmin) {
            // SuperAdmin always has all permission IDs
            $allIds = Cache::remember('all_permission_ids', 3600, function () {
                return Permission::pluck('id')->toArray();
            });

            return [$allIds, true];
        }

        // Cache user-specific permission IDs
        return Cache::remember("user_permissions_{$user->id}", 3600, function () use ($user) {
            $userRole = Roles::find($user->role_id);

            if (! $userRole || empty($userRole->akses)) {
                return [[], false];
            }

            $akses = $userRole->akses;

            if ($akses === 'Full access' || $akses === 'full access') {
                return [Permission::pluck('id')->toArray(), false];
            }

            $ids = [];
            if (is_array($akses)) {
                $ids = $akses;
            } else {
                $decoded = json_decode($akses, true);
                $ids = (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) ? $decoded : [];
            }

            return [array_map('intval', $ids), false];
        });
    }

    /**
     * Check if user is super admin (config-driven with fallback)
     */
    protected function isSuperAdmin($user): bool
    {
        if (! $user) {
            return false;
        }

        // Try to load role relationship if not already loaded
        if (! $user->relationLoaded('role')) {
            $user->load('role');
        }

        // Check using slug (preferred method)
        if ($user->role && ! empty($user->role->slug)) {
            return $user->role->slug === config('roles.super_admin_slug', 'super-admin');
        }

        // Fallback: Check using role_id (for backward compatibility)
        // Assume role_id 1 is super admin if slug is not available
        if ($user->role_id == 1) {
            return true;
        }

        return false;
    }

    /**
     * Get a map of permission keys/actions to IDs to avoid N+1 queries
     */
    protected function getPermissionMap()
    {
        if ($this->permissionMap !== null) {
            return $this->permissionMap;
        }

        $this->permissionMap = Cache::remember('global_permission_map', 3600, function () {
            $permissions = Permission::with(['menu', 'action'])->get();
            $map = [];
            foreach ($permissions as $p) {
                if ($p->menu && $p->action) {
                    $key = "{$p->menu->permission_key}:{$p->action->slug}";
                    $map[$key] = (int) $p->id;
                }
            }

            return $map;
        });

        return $this->permissionMap;
    }

    /**
     * Check if user has ANY permission for a given menu key
     */
    public function hasMenuAccess($menuKey, $userPermissionIds, $isSuperAdmin)
    {
        if ($isSuperAdmin) {
            return true;
        }

        $map = $this->getPermissionMap();

        // Find all IDs in the map that belong to this menuKey
        $requiredIds = [];
        foreach ($map as $key => $id) {
            if (str_starts_with($key, "{$menuKey}:")) {
                $requiredIds[] = $id;
            }
        }

        if (empty($requiredIds)) {
            return false;
        }

        return ! empty(array_intersect($requiredIds, $userPermissionIds));
    }

    /**
     * Check specific permission (e.g., 'tables', 'read')
     * This uses the cached map to avoid database queries
     */
    public function hasPermission($menuKey, $actionSlug, $permissionIds, $isSuperAdmin)
    {
        if ($isSuperAdmin) {
            return true;
        }

        $map = $this->getPermissionMap();
        $key = "{$menuKey}:{$actionSlug}";

        if (! isset($map[$key])) {
            return false;
        }

        return in_array($map[$key], $permissionIds);
    }

    /**
     * Check if user has access to a specific menu item
     */
    public function hasMenuItemAccess($menuItem, $permissionIds, $isSuperAdmin)
    {
        if ($isSuperAdmin) {
            return true;
        }

        // If the item has a specific permission_key (like 'roles' or 'users')
        if ($menuItem->permission_key) {
            return $this->hasPermission($menuItem->permission_key, 'read', $permissionIds, $isSuperAdmin);
        }

        // Otherwise, check if it's linked to a dynamic permission
        $itemPermissions = Cache::remember("item_perms_{$menuItem->id}", 3600, function () use ($menuItem) {
            return Permission::where('menu_item_id', $menuItem->id)
                ->whereHas('action', fn ($q) => $q->where('slug', 'read'))
                ->pluck('id')
                ->toArray();
        });

        return ! empty(array_intersect($itemPermissions, $permissionIds));
    }
}
