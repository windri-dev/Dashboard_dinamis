<?php

namespace App\Services;

use App\Models\Action;
use App\Models\DynamicMenu;
use App\Models\DynamicMenuItem;
use App\Models\Permission;
use Illuminate\Support\Facades\DB;

class NavigationService
{
    protected $cacheService;

    public function __construct(CacheService $cacheService)
    {
        $this->cacheService = $cacheService;
    }

    /**
     * Create a new menu and sync permissions
     */
    public function createMenu(array $data)
    {
        return DB::transaction(function () use ($data) {
            $menu = DynamicMenu::create($data);
            $this->syncMenuPermissions($menu);

            return $menu;
        });
    }

    public function updateMenu(DynamicMenu $menu, array $data)
    {
        return DB::transaction(function () use ($menu, $data) {
            $menu->update($data);
            $this->syncMenuPermissions($menu);

            // Invalidate cache
            $this->cacheService->invalidatePermissions();
            $this->cacheService->invalidateMenus();

            return $menu;
        });
    }

    /**
     * Store menu item and sync permissions
     */
    public function createMenuItem(array $data)
    {
        return DB::transaction(function () use ($data) {
            $menuItem = DynamicMenuItem::create($data);
            $this->syncMenuItemPermissions($menuItem);

            return $menuItem;
        });
    }

    public function updateMenuItem(DynamicMenuItem $item, array $data)
    {
        return DB::transaction(function () use ($item, $data) {
            $item->update($data);
            $this->syncMenuItemPermissions($item);

            // Invalidate cache
            $this->cacheService->invalidatePermissions();
            $this->cacheService->invalidateMenus();

            return $item;
        });
    }

    /**
     * Sync permissions for a menu based on available actions
     */
    public function syncMenuPermissions(DynamicMenu $menu)
    {
        $actions = Action::all();
        foreach ($actions as $action) {
            Permission::firstOrCreate([
                'menu_id' => $menu->id,
                'menu_item_id' => null,
                'action_id' => $action->id,
            ]);
        }
    }

    /**
     * Sync permissions for a menu item
     */
    public function syncMenuItemPermissions(DynamicMenuItem $menuItem)
    {
        $actions = Action::all();
        foreach ($actions as $action) {
            // Check for existing permission that might have null menu_item_id
            $existing = Permission::where('menu_id', $menuItem->dynamic_menu_id)
                ->whereNull('menu_item_id')
                ->where('action_id', $action->id)
                ->first();

            if ($existing) {
                $existing->update(['menu_item_id' => $menuItem->id]);
            } else {
                Permission::firstOrCreate([
                    'menu_id' => $menuItem->dynamic_menu_id,
                    'menu_item_id' => $menuItem->id,
                    'action_id' => $action->id,
                ]);
            }
        }
    }

    /**
     * Cleanup orphaned permissions
     */
    public function cleanupPermissions()
    {
        return DB::transaction(function () {
            $deletedMenus = Permission::whereNotIn('menu_id', DynamicMenu::pluck('id'))->delete();
            $deletedMenuItems = Permission::whereNotNull('menu_item_id')
                ->whereNotIn('menu_item_id', DynamicMenuItem::pluck('id'))
                ->delete();
            $deletedActions = Permission::whereNotIn('action_id', Action::pluck('id'))->delete();

            return [
                'orphaned_menus' => $deletedMenus,
                'orphaned_menu_items' => $deletedMenuItems,
                'orphaned_actions' => $deletedActions,
            ];
        });
    }

    /**
     * Bulk sync all permissions
     */
    public function bulkSync()
    {
        return DB::transaction(function () {
            $menus = DynamicMenu::all();
            foreach ($menus as $menu) {
                $this->syncMenuPermissions($menu);
            }

            $items = DynamicMenuItem::all();
            foreach ($items as $item) {
                $this->syncMenuItemPermissions($item);
            }

            return [
                'menus' => $menus->count(),
                'items' => $items->count(),
                'total' => Permission::count(),
            ];
        });
    }
}
