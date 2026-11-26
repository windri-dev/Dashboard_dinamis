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
                <h1 class="page-title">Jadwal Backup Otomatis</h1>
                <p class="text-muted">Atur backup database untuk berjalan secara otomatis secara berkala.</p>
            </div>
            <div style="display: flex; gap: 10px;">
                <a href="{{ route('settings.backups.scheduleCreate') }}" class="btn btn-primary" style="background: var(--color-success); color: white; border-color: var(--color-success);">
                    <i class="fas fa-plus me-2"></i>Buat Jadwal Baru
                </a>
                <a href="{{ route('settings.backups.index') }}" class="btn btn-secondary">
                    <i class="fas fa-arrow-left me-2"></i>Kembali
                </a>
            </div>
        </div>

        <div class="table-container">
            <div class="table-wrapper">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Nama Jadwal</th>
                            <th>Frekuensi</th>
                            <th>Waktu</th>
                            <th>Tipe Backup</th>
                            <th>Status</th>
                            <th>Terakhir Dijalankan</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($schedules as $schedule)
                            <tr>
                                <td>
                                    <strong>{{ $schedule->name }}</strong>
                                </td>
                                <td>
                                    <span class="badge bg-info">{{ ucfirst($schedule->frequency) }}</span>
                                    @if($schedule->frequency === 'weekly')
                                        <small class="text-muted d-block">
                                            @php
                                                $days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
                                                echo $days[(int)$schedule->day_of_week] ?? 'N/A';
                                            @endphp
                                        </small>
                                    @elseif($schedule->frequency === 'monthly')
                                        <small class="text-muted d-block">Tanggal {{ $schedule->day_of_month }}</small>
                                    @endif
                                </td>
                                <td>
                                    <code>{{ $schedule->time }}</code>
                                </td>
                                <td>
                                    <span class="badge bg-{{ $schedule->backup_type === 'full' ? 'primary' : 'warning' }}">
                                        {{ ucfirst($schedule->backup_type) }}
                                    </span>
                                    @if($schedule->backup_type === 'selective' && $schedule->tables_to_backup)
                                        <small class="text-muted d-block">
                                            {{ count($schedule->tables_to_backup) }} tabel
                                        </small>
                                    @endif
                                </td>
                                <td>
                                    <div class="form-check form-switch d-inline-block">
                                        <form action="{{ route('settings.backups.scheduleToggle', $schedule) }}" method="POST" class="d-inline">
                                            @csrf
                                            @method('PATCH')
                                            <input class="form-check-input cursor-pointer" type="checkbox" 
                                                   {{ $schedule->is_active ? 'checked' : '' }}
                                                   onchange="this.form.submit()">
                                        </form>
                                    </div>
                                </td>
                                <td>
                                    @if($schedule->last_run_at)
                                        <small>{{ $schedule->last_run_at->format('d-m-Y H:i') }}</small>
                                        <div class="badge bg-{{ str_contains($schedule->last_run_status, 'Success') ? 'success' : 'danger' }} mt-1">
                                            {{ str_contains($schedule->last_run_status, 'Success') ? '✓' : '✗' }}
                                        </div>
                                    @else
                                        <span class="text-muted small">Belum pernah dijalankan</span>
                                    @endif
                                </td>
                                <td class="action-cell">
                                    <div class="action-buttons justify-content-end">
                                        <div class="action-card-mini edit-card">
                                            <a href="{{ route('settings.backups.scheduleEdit', $schedule->id) }}" 
                                               class="btn btn-sm btn-primary btn-action-card" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                        </div>
                                        <div class="action-card-mini delete-card">
                                            <form action="{{ route('settings.backups.scheduleDestroy', $schedule) }}" method="POST" 
                                                  class="d-inline" onsubmit="return confirm('Hapus jadwal ini?');">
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
                                    <i class="fas fa-calendar-alt fa-3x text-muted mb-3 opacity-25"></i>
                                    <h3 class="h5 text-muted">Belum ada jadwal backup</h3>
                                    <p class="text-muted small">Mulai dengan <a href="{{ route('settings.backups.scheduleCreate') }}">membuat jadwal baru</a></p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        @if($schedules->hasPages())
            <div class="mt-4">
                {{ $schedules->links() }}
            </div>
        @endif

        <!-- Info Box -->
        <div class="card mt-4" style="border-left: 4px solid var(--color-info);">
            <div class="card-body">
                <h5 class="card-title text-info mb-3">
                    <i class="fas fa-info-circle me-2"></i>Cara Kerja Jadwal Backup
                </h5>
                <p class="card-text mb-2">
                    Jadwal backup akan berjalan otomatis berdasarkan konfigurasi yang Anda atur. Untuk memastikan jadwal berjalan dengan baik:
                </p>
                <ul class="mb-0 small text-muted">
                    <li><strong>Laravel Task Scheduler</strong> harus dikonfigurasi di server Anda.</li>
                    <li><strong>Status Aktif</strong> harus diaktifkan untuk menjalankan jadwal.</li>
                    <li><strong>Space Penyimpanan</strong> harus mencukupi untuk file backup baru.</li>
                </ul>
            </div>
        </div>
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
