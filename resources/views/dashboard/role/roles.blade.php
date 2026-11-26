@extends('layouts.app')

@section('content')

<!-- Modern Alert Container -->
<div id="alertContainer" style="position: fixed; top: 20px; right: 20px; z-index: 9999; max-width: 400px;">
    @if(session('success'))
        <div class="modern-alert alert-success" role="alert">
            <div class="alert-content">
                <div class="alert-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="alert-text">
                    <strong>Berhasil!</strong>
                    <p>{{ session('success') }}</p>
                </div>
                <button class="alert-close" data-alert-close="true">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="alert-progress"></div>
        </div>
    @endif

    @if(session('error'))
        <div class="modern-alert alert-error" role="alert">
            <div class="alert-content">
                <div class="alert-icon">
                    <i class="fas fa-exclamation-circle"></i>
                </div>
                <div class="alert-text">
                    <strong>Gagal!</strong>
                    <p>{{ session('error') }}</p>
                </div>
                <button class="alert-close" data-alert-close="true">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="alert-progress"></div>
        </div>
    @endif

    @if(session('warning'))
        <div class="modern-alert alert-warning" role="alert">
            <div class="alert-content">
                <div class="alert-icon">
                    <i class="fas fa-exclamation-triangle"></i>
                </div>
                <div class="alert-text">
                    <strong>Peringatan!</strong>
                    <p>{{ session('warning') }}</p>
                </div>
                <button class="alert-close" data-alert-close="true">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="alert-progress"></div>
        </div>
    @endif

    @if(session('info'))
        <div class="modern-alert alert-info" role="alert">
            <div class="alert-content">
                <div class="alert-icon">
                    <i class="fas fa-info-circle"></i>
                </div>
                <div class="alert-text">
                    <strong>Info!</strong>
                    <p>{{ session('info') }}</p>
                </div>
                <button class="alert-close" data-alert-close="true">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="alert-progress"></div>
        </div>
    @endif
</div>
<section class="main">
    <div class="page-header">
        <h1 class="page-title">Roles Management</h1>
        <a href="{{ route('settings.roles.create') }}" class="btn btn-primary">
            <i class="fas fa-plus"></i> Add New Role
        </a>
    </div>

    <div class="table-wrapper">
        <table class="table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Role Name</th>
                    <th>Akses</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                    @forelse($roles as $index => $role)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td>
                                {{ $role->role }}
                                @if($role->id == 1)
                                    <span class="badge bg-dark ms-2" style="font-size: 10px; letter-spacing: 0.5px;">
                                        <i class="fas fa-crown text-warning me-1"></i> OWNER
                                    </span>
                                @endif
                            </td>
                            <td>
                                <!-- Button untuk toggle permissions -->
                                <button type="button" class="btn btn-outline-primary btn-sm" onclick="togglePermissionsSlide(this)">
                                    <span class="toggle-text">Lihat Akses</span>
                                    <i class="fas fa-chevron-down toggle-icon"></i>
                                </button>
                                
                                <!-- Container permissions yang bisa di-toggle -->
                                <div class="permissions-container">
                                    @php
                                        // Decode permission IDs dari akses
                                        $permissionIds = [];
                                        if ($role->akses === 'Full access' || $role->akses === 'full access' || $role->id == 1) {
                                            $permissionIds = 'full_access';
                                        } elseif (is_string($role->akses)) {
                                            $decoded = json_decode($role->akses, true);
                                            $permissionIds = is_array($decoded) ? $decoded : [];
                                        } elseif (is_array($role->akses)) {
                                            $permissionIds = $role->akses;
                                        }
                                        
                                        // Get readable permissions
                                        $readablePermissions = [];
                                        if ($permissionIds === 'full_access') {
                                            $readablePermissions = 'full_access';
                                        } elseif (!empty($permissionIds)) {
                                            $permissions = App\Models\Permission::with(['menu', 'menuItem', 'action'])
                                                            ->whereIn('id', $permissionIds)
                                                            ->get();
                                            $grouped = [];
                                            foreach ($permissions as $permission) {
                                                $menuName = $permission->menu->name ?? 'Unknown Menu';
                                                $menuItemName = $permission->menuItem->name ?? null;
                                                $actionName = $permission->action->nama ?? $permission->action->slug ?? 'Access';
                                                
                                                $key = $menuName . ($menuItemName ? ' > ' . $menuItemName : '');
                                                
                                                if (!isset($grouped[$key])) {
                                                    $grouped[$key] = [];
                                                }
                                                $grouped[$key][] = $actionName;
                                            }
                                            $readablePermissions = $grouped;
                                        }
                                    @endphp
                                    <div class="permissions-content">
                                        @if($readablePermissions === 'full_access')
                                            <span class="badge bg-primary"><i class="fas fa-check-double me-1"></i> Full Access</span>
                                        @elseif(empty($readablePermissions))
                                            <span class="badge bg-secondary">No Access</span>
                                        @else
                                            @foreach($readablePermissions as $menuPath => $actions)
                                                <div class="permission-item" style="margin-bottom: 8px; border-bottom: 1px solid #eee; padding-bottom: 5px;">
                                                    <strong style="color: #444; font-size: 13px;">{{ $menuPath }}</strong>
                                                    <div style="margin-top: 4px; display: flex; flex-wrap: wrap; gap: 4px;">
                                                        @foreach($actions as $action)
                                                            <span class="status status-info" style="font-size: 11px; padding: 2px 8px;">{{ $action }}</span>
                                                        @endforeach
                                                    </div>
                                                </div>
                                            @endforeach
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="action-cell">
                                <div class="action-buttons">
                                    @if($role->id != 1)
                                        <a href="{{ route('settings.roles.edit', $role->id) }}" class="btn btn-primary btn-sm" title="Edit Role">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        
                                        <form action="{{ route('settings.roles.destroy', $role->id) }}" method="POST" class="d-inline delete-form" onsubmit="return confirm('Apakah Anda yakin ingin menghapus role ini?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-danger" style="border: none;" title="Hapus Role">
                                                <i class="fas fa-trash-alt"></i>
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-muted" style="font-size: 12px; font-style: italic;">
                                            <i class="fas fa-lock me-1"></i> Locked
                                        </span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center">Tidak ada data role</td>
                        </tr>
                    @endforelse
            </tbody>
        </table>
    </div>
</section>
<script>
        // Function untuk toggle permissions
    function togglePermissionsSlide(button) {
        const container = button.parentElement.querySelector('.permissions-container');
        const toggleText = button.querySelector('.toggle-text');
        
        // Toggle class show pada container
        container.classList.toggle('show');
        
        // Toggle class active pada button untuk rotasi icon
        button.classList.toggle('active');
        
        // Update text button
        if (container.classList.contains('show')) {
            toggleText.textContent = 'Sembunyikan Akses';
        } else {
            toggleText.textContent = 'Lihat Akses';
        }
    }
</script>

@endsection