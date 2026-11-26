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
    </div>

    <section class="roles-section">
        <div class="roles-header">
            <div>
                <h1 class="page-title">Backup Database</h1>
                <p class="text-muted">Kelola semua backup database Anda secara aman.</p>
            </div>
            <div class="btn-group-backup" style="display: flex; gap: 10px;">
                <form action="{{ route('settings.backups.store') }}" method="POST" style="display: inline;">
                    @csrf
                    <button type="submit" class="btn btn-primary" onclick="return confirm('Mulai proses backup full database sekarang?')">
                        <i class="fas fa-plus me-2"></i>Backup Full
                    </button>
                </form>
                <a href="{{ route('settings.backups.selectiveForm') }}" class="btn btn-info" style="background: var(--color-info); color: white;">
                    <i class="fas fa-hand-pointer me-2"></i>Backup Selektif
                </a>
            </div>
        </div>

        <div class="table-container">
            <div class="table-wrapper">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Tipe</th>
                            <th>Nama Backup</th>
                            <th>Tabel</th>
                            <th>Ukuran</th>
                            <th>Status</th>
                            <th>Tanggal</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($backups as $backup)
                            <tr>
                                <td>
                                    <span class="badge bg-{{ $backup->backup_type === 'full' ? 'primary' : 'warning' }}">
                                        {{ ucfirst($backup->backup_type) }}
                                    </span>
                                </td>
                                <td>
                                    <strong>{{ $backup->name }}</strong>
                                </td>
                                <td>
                                    @if($backup->tables_included)
                                        <small class="text-muted">{{ count($backup->tables_included) }} tabel</small>
                                    @else
                                        <small class="text-muted">Semua tabel</small>
                                    @endif
                                </td>
                                <td>{{ $backup->file_size_formatted }}</td>
                                <td>
                                    <span class="badge bg-{{ $backup->status === 'valid' ? 'success' : 'danger' }}">
                                        {{ ucfirst($backup->status) }}
                                    </span>
                                </td>
                                <td>{{ $backup->backed_up_at->format('d-m-Y H:i') }}</td>
                                <td class="action-cell">
                                    <div class="action-buttons justify-content-end">
                                        <div class="action-card-mini view-card">
                                            <a href="{{ route('settings.backups.show', $backup) }}" class="btn btn-sm btn-info btn-action-card" title="Lihat Detail">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                        </div>
                                        <div class="action-card-mini edit-card">
                                            <a href="{{ route('settings.backups.download', $backup) }}" class="btn btn-sm btn-primary btn-action-card" title="Unduh">
                                                <i class="fas fa-download"></i>
                                            </a>
                                        </div>
                                        <div class="action-card-mini delete-card">
                                            <form action="{{ route('settings.backups.destroy', $backup) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus backup ini?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-danger btn-action-card" title="Hapus">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center py-5">
                                    <i class="fas fa-archive fa-3x text-muted mb-3 opacity-25"></i>
                                    <h3 class="h5 text-muted">Belum ada Backup</h3>
                                    <p class="text-muted small">Mulai dengan membuat backup pertama Anda</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if($backups->hasPages())
            <div class="mt-4">
                {{ $backups->links() }}
            </div>
        @endif
    </section>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Alert close functionality
            document.querySelectorAll('[data-alert-close]').forEach(button => {
                button.addEventListener('click', function() {
                    const alert = this.closest('.modern-alert');
                    alert.style.opacity = '0';
                    alert.style.transform = 'translateX(100%)';
                    setTimeout(() => alert.remove(), 300);
                });
            });
        });
    </script>
@endsection
