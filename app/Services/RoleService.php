<?php

namespace App\Services;

use App\Models\Permission;
use App\Models\Roles;
use Illuminate\Support\Facades\DB;

class RoleService
{
    /**
     * Group permissions by menu for UI display
     */
    public function getGroupedPermissions()
    {
        $permissions = Permission::with(['menu', 'menuItem', 'action'])->get();
        $grouped = [];

        foreach ($permissions as $permission) {
            $menuName = $permission->menu->name ?? 'Unknown Menu';

            if (! isset($grouped[$menuName])) {
                $grouped[$menuName] = [
                    'menu' => $permission->menu,
                    'menu_permissions' => [],
                    'menu_items' => [],
                ];
            }

            if ($permission->menuItem) {
                $menuItemName = $permission->menuItem->name;

                if (! isset($grouped[$menuName]['menu_items'][$menuItemName])) {
                    $grouped[$menuName]['menu_items'][$menuItemName] = [
                        'menu_item' => $permission->menuItem,
                        'permissions' => [],
                    ];
                }

                $permission->action_name = $permission->action->nama ?? 'Unknown Action';
                $grouped[$menuName]['menu_items'][$menuItemName]['permissions'][] = $permission;
            } else {
                $permission->action_name = $permission->action->nama ?? 'Unknown Action';
                $grouped[$menuName]['menu_permissions'][] = $permission;
            }
        }

        return $grouped;
    }

    /**
     * Create a new role
     */
    public function createRole(array $data)
    {
        return DB::transaction(function () use ($data) {
            $role = new Roles;
            $role->role = $data['role'];
            $role->akses = json_encode($data['permissions'] ?? []);
            $role->save();

            return $role;
        });
    }

    /**
     * Update an existing role
     */
    public function updateRole(Roles $role, array $data)
    {
        if ($role->id == 1) {
            throw new \Exception('Role Super Admin tidak dapat diubah!');
        }

        return DB::transaction(function () use ($role, $data) {
            $role->role = $data['role'];
            $role->akses = json_encode($data['permissions'] ?? []);
            $role->save();

            return $role;
        });
    }

    /**
     * Decode the 'akses' JSON into an array of permission IDs
     */
    public function decodePermissions($akses)
    {
        if ($akses === true || $akses === 'true' || $akses === '1') {
            return Permission::pluck('id')->toArray();
        }

        if (is_string($akses)) {
            $decoded = json_decode($akses, true);

            return is_array($decoded) ? $decoded : [];
        }

        return is_array($akses) ? $akses : [];
    }

    /**
     * Get detailed readable permissions for a role
     */
    public function getReadablePermissions(Roles $role)
    {
        $ids = $this->decodePermissions($role->akses);

        return Permission::with(['menu', 'menuItem', 'action'])
            ->whereIn('id', $ids)
            ->get();
    }
}
