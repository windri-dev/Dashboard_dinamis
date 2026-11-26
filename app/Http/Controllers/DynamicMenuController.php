<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMenuItemRequest;
use App\Http\Requests\StoreMenuRequest;
use App\Models\DynamicMenu;
use App\Models\DynamicMenuItem;
use App\Models\DynamicTable;
use App\Services\NavigationService;

class DynamicMenuController extends Controller
{
    protected $navService;

    public function __construct(NavigationService $navService)
    {
        $this->navService = $navService;
    }

    public function index()
    {
        $menus = DynamicMenu::with(['items.dynamicTable'])->ordered()->get();

        return view('settings.dynamic-menus.index', compact('menus'));
    }

    public function create()
    {
        return view('settings.dynamic-menus.create');
    }

    public function store(StoreMenuRequest $request)
    {
        try {
            $this->navService->createMenu($request->validated());

            return redirect()->route('settings.dynamic-menus.index')
                ->with('success', 'Menu berhasil ditambahkan');
        } catch (\Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function show(DynamicMenu $dynamicMenu)
    {
        $dynamicMenu->load('items');

        return view('settings.dynamic-menus.show', compact('dynamicMenu'));
    }

    public function edit(DynamicMenu $dynamicMenu)
    {
        return view('settings.dynamic-menus.edit', compact('dynamicMenu'));
    }

    public function update(StoreMenuRequest $request, DynamicMenu $dynamicMenu)
    {
        try {
            $this->navService->updateMenu($dynamicMenu, $request->validated());

            return redirect()->route('settings.dynamic-menus.index')
                ->with('success', 'Menu berhasil diperbarui');
        } catch (\Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function destroy(DynamicMenu $dynamicMenu)
    {
        try {
            $dynamicMenu->delete(); // Cascade delete handles permissions if set up, or add logic to service

            return redirect()->route('settings.dynamic-menus.index')
                ->with('success', 'Menu berhasil dihapus');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function menuItems(DynamicMenu $dynamicMenu)
    {
        $dynamicMenu->load('items');
        $tables = DynamicTable::active()->get();

        return view('settings.dynamic-menus.items', compact('dynamicMenu', 'tables'));
    }

    public function storeItem(StoreMenuItemRequest $request)
    {
        try {
            $this->navService->createMenuItem($request->validated());

            return back()->with('success', 'Item menu berhasil ditambahkan');
        } catch (\Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function updateItem(StoreMenuItemRequest $request, DynamicMenuItem $item)
    {
        try {
            $this->navService->updateMenuItem($item, $request->validated());

            return back()->with('success', 'Item menu berhasil diperbarui');
        } catch (\Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function destroyItem(DynamicMenuItem $item)
    {
        try {
            $item->delete();

            return back()->with('success', 'Item menu berhasil dihapus');
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    // Maintenance
    public function bulkSyncPermissions()
    {
        try {
            $stats = $this->navService->bulkSync();

            return response()->json(['success' => true, 'message' => 'Synced', 'stats' => $stats]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }
}
