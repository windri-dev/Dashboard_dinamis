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
                <h1 class="page-title">Koneksi Database Eksternal</h1>
                <p class="text-muted">Kelola koneksi ke server database lain untuk tabel dinamis.</p>
            </div>
            <a href="{{ route('settings.database-connections.create') }}" class="btn btn-primary">
                <i class="fas fa-plus me-2"></i>Tambah Koneksi
            </a>
        </div>

        <div class="table-container">
            <div class="table-wrapper">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Nama Koneksi</th>
                            <th>Driver</th>
                            <th>Host</th>
                            <th>Database</th>
                            <th>Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($connections as $connection)
                            <tr>
                                <td><strong>{{ $connection->name }}</strong></td>
                                <td><span class="badge bg-info" style="background: var(--color-info) !important;">{{ strtoupper($connection->driver) }}</span></td>
                                <td><code>{{ $connection->host }}:{{ $connection->port }}</code></td>
                                <td>{{ $connection->database }}</td>
                                <td>
                                    <span class="badge bg-{{ $connection->is_active ? 'success' : 'danger' }}" style="background: var(--color-{{ $connection->is_active ? 'success' : 'danger' }}) !important;">
                                        {{ $connection->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="action-cell">
                                    <div class="action-buttons justify-content-end">
                                        <div class="action-card-mini info-card">
                                            <button onclick="testConnection(this, {{ $connection->id }})" class="btn btn-sm btn-info btn-action-card" title="Test Koneksi">
                                                <i class="fas fa-plug"></i>
                                            </button>
                                        </div>
                                        <div class="action-card-mini edit-card">
                                            <a href="{{ route('settings.database-connections.edit', $connection) }}" class="btn btn-sm btn-primary btn-action-card" title="Edit">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                        </div>
                                        <div class="action-card-mini delete-card">
                                            <form action="{{ route('settings.database-connections.destroy', $connection) }}" method="POST" class="d-inline" onsubmit="return confirm('Hapus koneksi ini?');">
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
                                <td colspan="6" class="text-center py-5">
                                    <i class="fas fa-database fa-3x text-muted mb-3 opacity-25"></i>
                                    <h3 class="h5 text-muted">Belum ada Koneksi</h3>
                                    <p class="text-muted small">Tambahkan koneksi database pertama Anda</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    @push('scripts')
    <script>
        async function testConnection(btn, id) {
            const originalHtml = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            
            try {
                const response = await fetch(`/settings/database/connections/${id}/test`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        'Accept': 'application/json'
                    }
                });
                const result = await response.json();
                
                if (result.success) {
                    showToast('success', 'Berhasil!', result.message);
                } else {
                    showToast('error', 'Gagal!', result.message);
                }
            } catch (error) {
                showToast('error', 'Kesalahan!', 'Terjadi kesalahan saat menghubungi server.');
            } finally {
                btn.disabled = false;
                btn.innerHTML = originalHtml;
            }
        }

        function showToast(type, title, message) {
            const container = document.getElementById('alertContainer');
            const alert = document.createElement('div');
            alert.className = `modern-alert alert-${type}`;
            alert.innerHTML = `
                <div class="alert-content">
                    <div class="alert-icon">
                        <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'}"></i>
                    </div>
                    <div class="alert-text">
                        <strong>${title}</strong>
                        <p>${message}</p>
                    </div>
                </div>
                <div class="alert-progress"></div>
            `;
            container.appendChild(alert);
            
            setTimeout(() => {
                alert.style.opacity = '0';
                alert.style.transform = 'translateX(100%)';
                setTimeout(() => alert.remove(), 300);
            }, 5000);
        }

        document.addEventListener('DOMContentLoaded', function() {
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
    @endpush
@endsection
