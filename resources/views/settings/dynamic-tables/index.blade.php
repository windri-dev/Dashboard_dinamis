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
    
    <section class="roles-section" id="role">
        <div class="roles-header">
            <h1 class="page-title">Kelola Tabel</h1>
            <a href="{{ route('settings.dynamic-tables.create') }}" class="btn btn-primary">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path d="M12 5V19M5 12H19" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
                Tambah Tabel
            </a>
        </div>
        
        {{-- Table --}}
        <div class="table-container">
            @if($tables->count())
                <div class="table-wrapper">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Nama Tabel</th>
                                <th>Table Name</th>
                                <th>Kolom</th>
                                <th>Digunakan di Menu</th>
                                <th>Diskripsi</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($tables as $table)
                                <tr>
                                    <td><strong>{{ $table->name }}</strong></td>
                                    <td><code>{{ $table->table_name }}</code></td>
                                    <td>
                                        {{ $table->columns->count() }} kolom
                                        <a href="{{ route('settings.dynamic-table-columns', $table) }}" class="btn btn-sm btn-outline-primary ms-1">
                                            <i class="fas fa-columns"></i> Kelola
                                        </a>
                                    </td>
                                    <td>
                                        @if($table->menu_items && $table->menu_items->count())
                                            @foreach($table->menu_items as $menuItem)
                                                <span class="badge badge-info">
                                                    {{ $menuItem->menu->name }} > {{ $menuItem->name }}
                                                </span><br>
                                            @endforeach
                                        @else
                                            <span class="text-muted">Belum digunakan</span>
                                        @endif
                                    </td>
                                    <td>{{ $table->description ?? '-' }}</td>
                                    <td>
                                        <span class="badge badge-{{ $table->is_active ? 'success' : 'danger' }}">
                                            {{ $table->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </td>
                                    <td class="action-cell">
                                        <div class="action-buttons">
                                            <div class="action-card-mini edit-card">
                                                <a href="{{ route('settings.dynamic-tables.edit', $table->id) }}" class="btn btn-sm btn-primary btn-action-card" title="Edit">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                            </div>
                                            <div class="action-card-mini delete-card">
                                                <form action="{{ route('settings.dynamic-tables.destroy', $table->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this table?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-danger btn-action-card" title="Delete">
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
                    <i class="fas fa-table fa-3x text-muted mb-3"></i>
                    <h5 class="text-muted">Belum ada tabel dinamis</h5>
                    <p class="text-muted">Mulai dengan membuat tabel pertama Anda</p>
                    <a href="{{ route('settings.dynamic-tables.create') }}" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Tambah Tabel Pertama
                    </a>
                </div>
            @endif
        </div>
    </section>
@endsection