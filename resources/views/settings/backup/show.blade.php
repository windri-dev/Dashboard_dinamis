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
                <h1 class="page-title">Detail Backup</h1>
                <p class="text-muted">{{ $backup->name }}</p>
            </div>
            <div style="display: flex; gap: 10px;">
                <form action="{{ route('settings.backups.download', $backup) }}" method="GET" style="display: inline;">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-download me-2"></i>Unduh
                    </button>
                </form>
                <form action="{{ route('settings.backups.restore', $backup) }}" method="POST" style="display: inline;" onsubmit="return confirm('Restore database dari backup ini? Data saat ini akan diganti.');">
                    @csrf
                    <button type="submit" class="btn btn-warning" style="background: var(--color-warning); color: white; border-color: var(--color-warning);">
                        <i class="fas fa-redo me-2"></i>Restore
                    </button>
                </form>
                <a href="{{ route('settings.backups.index') }}" class="btn btn-secondary">
                    <i class="fas fa-arrow-left me-2"></i>Kembali
                </a>
            </div>
        </div>

        <div class="row">
            <div class="col-md-5">
                <!-- Metadata Section -->
                <div class="card mb-4">
                    <div class="card-header bg-light">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-info-circle me-2 text-primary"></i>Informasi Backup
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="detail-list">
                            <div class="detail-item mb-2">
                                <strong>Nama:</strong> <span class="text-muted">{{ $backup->name }}</span>
                            </div>
                            <div class="detail-item mb-2">
                                <strong>Database:</strong> <span class="text-muted">{{ $backup->database_name }}</span>
                            </div>
                            <div class="detail-item mb-2">
                                <strong>Tipe:</strong> 
                                <span class="badge bg-{{ $backup->backup_type === 'full' ? 'primary' : 'warning' }}">
                                    {{ ucfirst($backup->backup_type) }}
                                </span>
                            </div>
                            <div class="detail-item mb-2">
                                <strong>Status:</strong> 
                                <span class="badge bg-{{ $backup->status === 'valid' ? 'success' : 'danger' }}">
                                    {{ ucfirst($backup->status) }}
                                </span>
                            </div>
                            <div class="detail-item mb-2">
                                <strong>Ukuran:</strong> <span class="text-muted">{{ $backup->file_size_formatted }}</span>
                            </div>
                            <div class="detail-item mb-2">
                                <strong>Dibuat:</strong> <span class="text-muted">{{ $backup->backed_up_at->format('d-m-Y H:i:s') }}</span>
                            </div>
                        </div>

                        @if($backup->tables_included)
                            <div class="hr-dashed my-3"></div>
                            <strong>Tabel yang Disertakan:</strong>
                            <div class="mt-2" style="max-height: 200px; overflow-y: auto;">
                                @foreach($backup->tables_included as $table)
                                    <span class="badge bg-light text-dark border me-1 mb-1">{{ $table }}</span>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-md-7">
                <!-- Restore History Section -->
                <div class="card">
                    <div class="card-header bg-light">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-history me-2 text-primary"></i>Riwayat Restore
                        </h5>
                    </div>
                    <div class="card-body p-0">
                        @if($restoreHistories->count() > 0)
                            <div class="table-container shadow-none border-0 m-0">
                                <div class="table-wrapper">
                                    <table class="table table-sm">
                                        <thead>
                                            <tr>
                                                <th>Waktu</th>
                                                <th>Status</th>
                                                <th>Durasi</th>
                                                <th>User</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($restoreHistories as $history)
                                                <tr>
                                                    <td>{{ $history->restored_at->format('d-m-Y H:i') }}</td>
                                                    <td>
                                                        <span class="badge bg-{{ $history->status === 'success' ? 'success' : 'danger' }}">
                                                            {{ ucfirst($history->status) }}
                                                        </span>
                                                    </td>
                                                    <td>{{ $history->duration_seconds }}s</td>
                                                    <td>{{ $history->restoredByUser?->name ?? '-' }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        @else
                            <div class="text-center py-5">
                                <i class="fas fa-history fa-3x text-muted mb-3 opacity-25"></i>
                                <p class="text-muted">Belum ada riwayat restore</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>

    <style>
        .hr-dashed {
            border-top: 1px dashed #dee2e6;
            width: 100%;
        }
        .detail-item strong {
            display: inline-block;
            width: 100px;
        }
    </style>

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
