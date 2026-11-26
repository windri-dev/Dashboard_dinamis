<?php

namespace App\Http\Middleware;

use App\Models\Permission;
use App\Services\PermissionService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

class CheckPermission
{
    protected $permissionService;

    public function __construct(PermissionService $permissionService)
    {
        $this->permissionService = $permissionService;
    }

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        // Cek apakah user sudah login
        if (! Auth::check()) {
            return redirect()->route('login');
        }

        $user = Auth::user();

        // Get user permissions and superadmin status from service (uses cache)
        [$userPermissionIds, $isSuperAdmin] = $this->permissionService->getUserPermissions($user);

        if ($isSuperAdmin) {
            Log::info('SuperAdmin access granted', [
                'user_id' => $user->id,
                'permission' => $permission,
                'method' => $request->method(),
            ]);

            return $next($request);
        }

        // Validasi permissions tidak kosong
        if (empty($userPermissionIds)) {
            return $this->unauthorizedResponse(
                $request,
                'Role Anda tidak memiliki permission yang terdaftar!'
            );
        }

        // Tentukan aksi berdasarkan HTTP method
        $action = $this->getActionFromMethod($request->method());

        // Check if user has permission using service (uses cached map)
        if ($this->permissionService->hasPermission($permission, $action, $userPermissionIds, $isSuperAdmin)) {
            Log::info('Permission granted', [
                'user_id' => $user->id,
                'permission_key' => $permission,
                'action' => $action,
            ]);

            return $next($request);
        }

        // Akses ditolak
        Log::warning('Permission denied', [
            'user_id' => $user->id,
            'permission_key' => $permission,
            'action' => $action,
        ]);

        return $this->unauthorizedResponse(
            $request,
            'Anda tidak memiliki izin untuk melakukan tindakan ini!'
        );
    }

    /**
     * Tentukan aksi berdasarkan HTTP method
     */
    private function getActionFromMethod(string $method): string
    {
        return match (strtoupper($method)) {
            'POST' => 'create',
            'PUT', 'PATCH' => 'edit',
            'DELETE' => 'delete',
            default => 'read',
        };
    }

    /**
     * Response untuk unauthorized access
     */
    private function unauthorizedResponse(Request $request, string $message): Response
    {
        if ($request->expectsJson()) {
            return response()->json([
                'success' => false,
                'message' => $message,
            ], 403);
        }

        return redirect()->route('dashboard.index')->with('error', $message);
    }
}
