@php
    // Variables provided by MenuComposer:
    // $isSuperAdmin
    // $userPermissions
    // $dynamicMainMenus
    // $dynamicSettingsMenus
    // $permissionService
@endphp

<aside class="sidebar" role="navigation" aria-label="Main Navigation">
    <div class="sidebar-header">
        <a href="/dashboard" class="logo">
            <i class="fas fa-chart-line"></i>
            <span class="logo-text">Dashboard</span>
        </a>
    </div>
    <nav class="sidebar-menu">
        <div class="menu-title">Menu Utama</div>
        

        {{-- Dashboard/Beranda accessible for all authenticated users --}}
        <div class="menu-item {{ request()->is('dashboard') ? 'active' : '' }}">
            <a href="/dashboard" style="text-decoration: none; color: inherit;" aria-label="Pergi ke Beranda">
                <i class="fas fa-home"></i>
                <span class="menu-text">Beranda</span>
            </a>
        </div>

        {{-- Analitik Sistem accessible for all authenticated users --}}
        <div class="menu-item {{ request()->is('dashboard/analytics') ? 'active' : '' }}">
            <a href="{{ route('dashboard.analytics') }}" style="text-decoration: none; color: inherit;">
                <i class="fas fa-chart-bar"></i>
                <span class="menu-text">Analitik Sistem</span>
            </a>
        </div>

        <!-- Dynamic Main Menus -->
        @foreach($dynamicMainMenus as $menu)
            @if($menu->activeItems->isNotEmpty())
                <div class="menu-item dropdown">
                    <div class="dropdown-header">
                        <i class="{{ $menu->icon }}"></i>
                        <span class="menu-text">{{ $menu->name }}</span>
                        <i class="fas fa-chevron-down dropdown-icon"></i>
                    </div>
                    <div class="dropdown-content">
                        @foreach($menu->activeItems as $item)
                            <div class="sub-menu-item">
                                <a href="{{ $item->url }}">
                                    <i class="{{ $item->icon }}"></i>
                                    <span class="menu-text">{{ $item->name }}</span>
                                    @if($item->link_type === 'table' && $item->table_name)
                                        <small style="color: rgba(255,255,255,0.7); font-size: 11px; margin-left: 5px;">
                                            ({{ $item->table_name }})
                                        </small>
                                    @endif
                                </a>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        @endforeach

        <!-- Pengaturan Section -->
        <div class="menu-title">Pengaturan</div>
        
        <!-- Static Settings Menu -->
        @if($isSuperAdmin || $permissionService->hasPermission('settings', 'read', $userPermissions, $isSuperAdmin))
        <div class="menu-item dropdown">
            <div class="dropdown-header">
                <i class="fa fa-cogs" aria-hidden="true"></i>
                <span class="menu-text">Setting</span>
                <i class="fas fa-chevron-down dropdown-icon"></i>
            </div>

            <div class="dropdown-content">
                @if($isSuperAdmin || $permissionService->hasPermission('menus', 'read', $userPermissions, $isSuperAdmin))
                <div class="sub-menu-item">
                    <a href="{{ route('settings.dynamic-menus.index') }}">
                        <i class="fa fa-bars" aria-hidden="true"></i>
                        <span class="menu-text">Kelola Menu</span>
                    </a>
                </div>
                @endif

                @if($isSuperAdmin || $permissionService->hasPermission('tables', 'read', $userPermissions, $isSuperAdmin))
                <div class="sub-menu-item">
                    <a href="{{ route('settings.dynamic-tables.index') }}">
                        <i class="fa fa-table" aria-hidden="true"></i>
                        <span class="menu-text">Kelola Tabel</span>
                    </a>
                </div>
                @endif

                {{-- @if($isSuperAdmin || hasPermission('tables', 'read', $permissionIds, $isSuperAdmin))
                <div class="sub-menu-item">
                    <a href="{{ route('settings.data-generator.index') }}">
                        <i class="fas fa-magic" aria-hidden="true"></i>
                        <span class="menu-text">Data Generator</span>
                    </a>
                </div>
                @endif --}}

                @if($isSuperAdmin || $permissionService->hasPermission('api', 'read', $userPermissions, $isSuperAdmin))
                <div class="sub-menu-item">
                    <a href="{{ route('settings.api.index') }}" style="display: flex; align-items: center; gap: 8px;">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24"><path fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16.694 13.716a5.277 5.277 0 0 0 5.366-5.187a5.28 5.28 0 0 0-5.366-5.186c-.454 0-.906.055-1.347.165A4.93 4.93 0 0 0 10.882.75a4.855 4.855 0 0 0-4.9 4.342a4.38 4.38 0 0 0-4.043 4.3a4.4 4.4 0 0 0 4.471 4.322zm3.551 9.534v-6.534m-1.307 0h2.613m-2.613 6.534h2.613m-10.454 0v-2.614m.003 0h1.96a1.96 1.96 0 1 0 0-3.92H11.1zM1.949 23.25l.737-4.92a1.9 1.9 0 0 1 3.752 0l.738 4.92m-4.884-2.287h4.541"/></svg>
                        <span class="menu-text">Kelola API</span>
                    </a>
                </div>
                @endif
            </div>
        </div>
        @endif

        @if($isSuperAdmin || $permissionService->hasPermission('database', 'read', $userPermissions, $isSuperAdmin))
        <div class="menu-item dropdown {{ request()->is('settings/database*') ? 'active' : '' }}">
            <div class="dropdown-header">
                <i class="fas fa-database"></i>
                <span class="menu-text">Manajemen Database</span>
                <i class="fas fa-chevron-down dropdown-icon"></i>
            </div>

            <div class="dropdown-content">
                <div class="sub-menu-item">
                    <a href="{{ route('settings.backups.index') }}" class="{{ request()->routeIs('settings.backups.*') ? 'active' : '' }}">
                        <i class="fas fa-file-export"></i>
                        <span class="menu-text">Backup SQL</span>
                    </a>
                </div>
                <div class="sub-menu-item">
                    <a href="{{ route('settings.database-connections.index') }}" class="{{ request()->routeIs('settings.database-connections.*') ? 'active' : '' }}">
                        <i class="fas fa-network-wired"></i>
                        <span class="menu-text">Koneksi Eksternal</span>
                    </a>
                </div>
            </div>
        </div>
        @endif

        <!-- Dynamic Settings Menus -->
        @foreach($dynamicSettingsMenus as $menu)
            @if($menu->activeItems->isNotEmpty())
                <div class="menu-item dropdown">
                    <div class="dropdown-header">
                        <i class="{{ $menu->icon }}"></i>
                        <span class="menu-text">{{ $menu->name }}</span>
                        <i class="fas fa-chevron-down dropdown-icon"></i>
                    </div>
                    <div class="dropdown-content">
                        @foreach($menu->activeItems as $item)
                            <div class="sub-menu-item">
                                <a href="{{ $item->url }}">
                                    <i class="{{ $item->icon }}"></i>
                                    <span class="menu-text">{{ $item->name }}</span>
                                </a>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        @endforeach

        <!-- Management Menu (Roles & Users) -->
        @php
            // Check if user has any management permissions
            $hasRoleAccess = $isSuperAdmin || $permissionService->hasPermission('roles', 'read', $userPermissions, $isSuperAdmin);
            $hasUserAccess = $isSuperAdmin || $permissionService->hasPermission('users', 'read', $userPermissions, $isSuperAdmin);
            $hasManagementAccess = $hasRoleAccess || $hasUserAccess;
        @endphp

        @if($hasManagementAccess)
        <div class="menu-item dropdown">
            <div class="dropdown-header">
                <i class="fa-solid fa-shield"></i>
                <span class="menu-text">Management</span>
                <i class="fas fa-chevron-down dropdown-icon"></i>
            </div>

            <div class="dropdown-content">
                @if($hasRoleAccess)
                <div class="sub-menu-item">
                    <a href="{{ route('settings.roles.index') }}">
                        <i class="fas fa-user-cog"></i>
                        <span class="menu-text">Role</span>
                    </a>
                </div>
                @endif

                @if($hasUserAccess)
                <div class="sub-menu-item">
                    <a href="{{ route('settings.users.index') }}">
                        <i class="fa fa-users" aria-hidden="true"></i>
                        <span class="menu-text">User</span>
                    </a>
                </div>
                @endif
            </div>
        </div>
        @endif



        <!-- Static Bottom Menus -->
        <div class="menu-item">
            <a href="#" style="text-decoration: none; color: inherit;">
                <i class="fas fa-question-circle"></i>
                <span class="menu-text">Bantuan</span>
            </a>
        </div>
    </nav>
</aside>