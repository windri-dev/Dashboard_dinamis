<?php

namespace App\Http\ViewComposers;

use App\Models\DynamicMenu;
use App\Services\PermissionService;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class MenuComposer
{
    protected $permissionService;

    public function __construct(PermissionService $permissionService)
    {
        $this->permissionService = $permissionService;
    }

    /**
     * Bind data to the view.
     */
    public function compose(View $view)
    {
        $user = Auth::user();
        if (! $user) {
            return;
        }

        [$permissionIds, $isSuperAdmin] = $this->permissionService->getUserPermissions($user);

        // Fetch and filter Main Menus
        $dynamicMainMenus = DynamicMenu::active()
            ->byCategory('main')
            ->ordered()
            ->with('activeItems')
            ->get()
            ->filter(function ($menu) use ($permissionIds, $isSuperAdmin) {
                return $this->permissionService->hasMenuAccess($menu->permission_key, $permissionIds, $isSuperAdmin);
            });

        // Fetch and filter Settings Menus
        $dynamicSettingsMenus = DynamicMenu::active()
            ->byCategory('settings')
            ->ordered()
            ->with('activeItems')
            ->get()
            ->filter(function ($menu) use ($permissionIds, $isSuperAdmin) {
                return $this->permissionService->hasMenuAccess($menu->permission_key, $permissionIds, $isSuperAdmin);
            });

        // Filter menu items for each menu
        $this->filterMenuItems($dynamicMainMenus, $permissionIds, $isSuperAdmin);
        $this->filterMenuItems($dynamicSettingsMenus, $permissionIds, $isSuperAdmin);

        // Pass variables to view
        $view->with([
            'isSuperAdmin' => $isSuperAdmin,
            'userPermissions' => $permissionIds,
            'dynamicMainMenus' => $dynamicMainMenus,
            'dynamicSettingsMenus' => $dynamicSettingsMenus,
            'permissionService' => $this->permissionService, // Allow individual checks in view if needed
        ]);
    }

    protected function filterMenuItems($menus, $permissionIds, $isSuperAdmin)
    {
        foreach ($menus as $menu) {
            $menu->setRelation('activeItems', $menu->activeItems->filter(function ($item) use ($permissionIds, $isSuperAdmin) {
                return $this->permissionService->hasMenuItemAccess($item, $permissionIds, $isSuperAdmin);
            }));
        }
    }
}
