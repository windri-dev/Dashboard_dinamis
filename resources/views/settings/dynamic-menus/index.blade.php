@extends('layouts.app')

@section('content')

    <!-- Alert Container -->
    <div id="alertContainer" style="position: fixed; top: 20px; right: 20px; z-index: 9999; max-width: 400px;">
        @if(session('success'))
            <div class="alert alert-success alert-dismissible" role="alert">
                <i class="fas fa-check-circle me-2"></i>
                <strong>Berhasil!</strong> {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger alert-dismissible" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i>
                <strong>Gagal!</strong> {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @if(session('warning'))
            <div class="alert alert-warning alert-dismissible" role="alert">
                <i class="fas fa-exclamation-triangle me-2"></i>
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

    <section class="roles-section" id="dynamic-menus">
        <div class="page-header">
            <h1 class="page-title">Tabel Menu</h1>
            <a href="{{ route('settings.dynamic-menus.create') }}" class="btn btn-primary">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M12 5V19M5 12H19" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                Tambah Menu
            </a> 
        </div>

        {{-- Table --}}
        <div class="table-container">
            @if($menus->count() > 0)
                <div class="table-wrapper">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Nama Menu</th>
                                <th>Icon</th>
                                <th>Kategori</th>
                                <th>Permission</th>
                                <th>Sub Menu</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>  
                            @foreach($menus as $menu)
                                <tr>
                                    <td><strong>{{ $menu->name }}</strong></td>
                                    <td><i class="{{ $menu->icon }}"></i> {{ $menu->icon }}</td>
                                    <td>
                                        <span class="status status-{{ $menu->category === 'main' ? 'primary' : 'secondary' }}">
                                            {{ $menu->category === 'main' ? 'Menu Utama' : 'Pengaturan' }}
                                        </span>
                                    </td>
                                    <td>{{ $menu->permission_key ?: '-' }}</td>
                                    <td>
                                        {{ $menu->items->count() }} item
                                        <a href="{{ route('settings.dynamic-menu-items', $menu) }}" class="btn btn-sm btn-outline-primary ms-1">
                                            <i class="fas fa-list"></i> Kelola
                                        </a>
                                    </td>
                                    <td>
                                        <span class="status status-{{ $menu->is_active ? 'success' : 'danger' }}">
                                            {{ $menu->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </td>
                                    <td class="action-cell">
                                        <div class="action-buttons">
                                            <div class="action-card-mini edit-card">
                                                <a href="{{ route('settings.dynamic-menus.edit', $menu) }}" class="btn btn-sm btn-primary btn-action-card" title="Edit">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                            </div>
                                            <div class="action-card-mini delete-card">
                                                <form action="{{ route('settings.dynamic-menus.destroy', $menu) }}" method="POST" class="d-inline">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-danger btn-action-card" 
                                                            onclick="return confirm('Are you sure you want to delete this menu?')" title="Delete">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="text-center py-4">
                    <i class="fas fa-bars fa-3x text-muted mb-3"></i>
                    <h5 class="text-muted">Belum ada menu dinamis</h5>
                    <p class="text-muted">Mulai dengan membuat menu pertama Anda</p>
                    <a href="{{ route('settings.dynamic-menus.create') }}" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Tambah Menu Pertama
                    </a>
                </div>
            @endif
        </div>
    </section>
@endsection
