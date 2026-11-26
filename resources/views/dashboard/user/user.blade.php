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
            <strong>Peringatan!</strong> {{ session('warning') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if(session('info'))
        <div class="alert alert-info alert-dismissible" role="alert">
            <i class="fas fa-info-circle me-2"></i>
            <strong>Info!</strong> {{ session('info') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
</div>

<main id="user">
    <div class="page-header">
        <h1>User Management</h1>
        <a href="{{ route('settings.users.create') }}" class="btn btn-primary">
            <i class="fas fa-plus me-2"></i>
            Add New User
        </a>
    </div>

    <div class="table-wrapper">
        <table class="table">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Nama</th>
                    <th>Username</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($users as $index => $user)
                    <tr>
                        <td>{{ $index + 1 }}</td>
                        <td>{{ $user->nama }}</td>
                        <td>{{ $user->username }}</td>
                        <td>
                            <span class="status status-primary">{{ $user->role->role}}</span>
                        </td>
                        <td>
                            <span class="status status-success">Active</span>
                        </td>
                        <td class="action-cell">
                            <div class="action-buttons">
                                <div class="action-card-mini view-card">
                                    <a href="#" class="btn btn-secondary" title="View">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                </div>
                                <div class="action-card-mini edit-card">
                                    <a href="{{ route('settings.users.edit', $user->id) }}" class="btn btn-sm btn-primary btn-action-card" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                </div>
                                <div class="action-card-mini delete-card">
                                    <form action="{{ route('settings.users.destroy', $user->id) }}" method="POST" class="d-inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger btn-action-card" 
                                                onclick="return confirm('Are you sure you want to delete this user?')" title="Delete">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center">Tidak ada data user</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</main>

@endsection