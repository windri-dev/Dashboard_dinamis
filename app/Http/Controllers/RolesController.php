<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRoleRequest;
use App\Models\Action;
use App\Models\Roles;
use App\Services\RoleService;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class RolesController extends Controller implements HasMiddleware
{
    protected $roleService;

    public function __construct(RoleService $roleService)
    {
        $this->roleService = $roleService;
    }

    public static function middleware(): array
    {
        return [
            new Middleware(function ($request, $next) {
                if (auth()->check() && auth()->user()->role_id != 1) {
                    return abort(403, 'Akses Terbatas: Hanya Owner yang dapat mengelola Role.');
                }

                return $next($request);
            }),
        ];
    }

    public function index()
    {
        $roles = Roles::with('users')->get();

        return view('dashboard.role.roles', compact('roles'));
    }

    public function create()
    {
        $groupedPermissions = $this->roleService->getGroupedPermissions();
        $actions = Action::all();

        return view('dashboard.role.create', compact('groupedPermissions', 'actions'));
    }

    public function store(StoreRoleRequest $request)
    {
        try {
            $this->roleService->createRole($request->validated());

            return redirect()->route('settings.roles.index')->with('success', 'Role berhasil dibuat!');
        } catch (\Exception $e) {
            return back()->withErrors(['error' => 'Gagal membuat role: '.$e->getMessage()]);
        }
    }

    public function edit($id)
    {
        $role = Roles::findOrFail($id);
        if ($role->id == 1) {
            return redirect()->route('settings.roles.index')->with('error', 'Role Super Admin tidak dapat diubah!');
        }

        $groupedPermissions = $this->roleService->getGroupedPermissions();
        $actions = Action::all();
        $assignedPermissions = $this->roleService->decodePermissions($role->akses);

        return view('dashboard.role.edit', compact('role', 'groupedPermissions', 'assignedPermissions', 'actions'));
    }

    public function update(StoreRoleRequest $request, $id)
    {
        $role = Roles::findOrFail($id);
        try {
            $this->roleService->updateRole($role, $request->validated());

            return redirect()->route('settings.roles.index')->with('success', 'Role berhasil diperbarui!');
        } catch (\Exception $e) {
            return back()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function destroy($id)
    {
        $role = Roles::findOrFail($id);
        if ($role->id == 1 || strtolower($role->role) === 'superadmin') {
            return redirect()->route('settings.roles.index')->with('error', 'Role Super Admin tidak dapat dihapus!');
        }

        if ($role->users()->count() > 0) {
            return redirect()->route('settings.roles.index')->with('error', 'Role masih digunakan!');
        }

        $role->delete();

        return redirect()->route('settings.roles.index')->with('success', 'Role berhasil dihapus!');
    }
}
