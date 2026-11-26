@extends('layouts.app')

@section('content')
    <section class="roles-section">
        <div class="roles-header">
            <div>
                <h1 class="page-title">Edit Koneksi Database</h1>
                <p class="text-muted">Perbarui konfigurasi server: <strong>{{ $databaseConnection->name }}</strong></p>
            </div>
            <a href="{{ route('settings.database-connections.index') }}" class="btn btn-secondary">
                <i class="fas fa-arrow-left me-2"></i>Kembali
            </a>
        </div>

        <div class="card">
            <div class="card-body">
                <form action="{{ route('settings.database-connections.update', $databaseConnection) }}" method="POST">
                    @csrf
                    @method('PUT')

                    <div class="row">
                        <!-- Basic Info -->
                        <div class="col-md-12 mb-4">
                            <label for="name" class="form-label">
                                <i class="fas fa-tag me-2 text-primary"></i>Nama Koneksi (Label)
                            </label>
                            <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror" 
                                   value="{{ old('name', $databaseConnection->name) }}" placeholder="Contoh: Server Production Utama" required>
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Driver & Host -->
                        <div class="col-md-6 mb-4">
                            <label for="driver" class="form-label">
                                <i class="fas fa-microchip me-2 text-primary"></i>Database Driver
                            </label>
                            <select name="driver" id="driver" class="form-select @error('driver') is-invalid @enderror" required>
                                <option value="mysql" {{ old('driver', $databaseConnection->driver) == 'mysql' ? 'selected' : '' }}>MySQL / MariaDB</option>
                                <option value="pgsql" {{ old('driver', $databaseConnection->driver) == 'pgsql' ? 'selected' : '' }}>PostgreSQL</option>
                                <option value="sqlsrv" {{ old('driver', $databaseConnection->driver) == 'sqlsrv' ? 'selected' : '' }}>SQL Server</option>
                            </select>
                            @error('driver')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6 mb-4">
                            <label for="host" class="form-label">
                                <i class="fas fa-server me-2 text-primary"></i>Host / IP Address
                            </label>
                            <input type="text" name="host" id="host" class="form-control @error('host') is-invalid @enderror" 
                                   value="{{ old('host', $databaseConnection->host) }}" placeholder="127.0.0.1" required>
                            @error('host')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Port & Database -->
                        <div class="col-md-6 mb-4">
                            <label for="port" class="form-label">
                                <i class="fas fa-door-open me-2 text-primary"></i>Port
                            </label>
                            <input type="text" name="port" id="port" class="form-control @error('port') is-invalid @enderror" 
                                   value="{{ old('port', $databaseConnection->port) }}" placeholder="3306" required>
                            @error('port')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6 mb-4">
                            <label for="database" class="form-label">
                                <i class="fas fa-database me-2 text-primary"></i>Nama Database
                            </label>
                            <input type="text" name="database" id="database" class="form-control @error('database') is-invalid @enderror" 
                                   value="{{ old('database', $databaseConnection->database) }}" required>
                            @error('database')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Username & Password -->
                        <div class="col-md-6 mb-4">
                            <label for="username" class="form-label">
                                <i class="fas fa-user me-2 text-primary"></i>Username
                            </label>
                            <input type="text" name="username" id="username" class="form-control @error('username') is-invalid @enderror" 
                                   value="{{ old('username', $databaseConnection->username) }}" required>
                            @error('username')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6 mb-4">
                            <label for="password" class="form-label">
                                <i class="fas fa-key me-2 text-primary"></i>Password
                            </label>
                            <input type="password" name="password" id="password" class="form-control @error('password') is-invalid @enderror" 
                                   placeholder="•••••••• (Kosongkan jika tidak ingin diubah)">
                            @error('password')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Status Switch -->
                        <div class="col-md-12 mb-4">
                            <div class="form-check form-switch custom-switch">
                                <input type="hidden" name="is_active" value="0">
                                <input class="form-check-input" type="checkbox" name="is_active" id="is_active" value="1" {{ old('is_active', $databaseConnection->is_active) ? 'checked' : '' }}>
                                <label class="form-check-label ms-2" for="is_active">Aktifkan Koneksi Ini</label>
                            </div>
                        </div>
                    </div>

                    <div class="form-footer mt-4 pt-4 border-top d-flex justify-content-end gap-2">
                        <button type="button" id="btnTestDirect" class="btn btn-info px-4">
                            <i class="fas fa-plug me-2"></i>Test Koneksi
                        </button>
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="fas fa-save me-2"></i>Perbarui Koneksi
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </section>

    <!-- Modern Alert Container -->
    <div id="alertContainer" style="position: fixed; top: 20px; right: 20px; z-index: 9999; max-width: 400px;"></div>

    <style>
        .custom-switch .form-check-input {
            width: 3em;
            height: 1.5em;
            cursor: pointer;
        }
        .custom-switch .form-check-input:checked {
            background-color: var(--color-success);
            border-color: var(--color-success);
        }
    </style>

    @push('scripts')
    <script>
        document.getElementById('btnTestDirect').addEventListener('click', async function() {
            const btn = this;
            const form = btn.closest('form');
            const originalHtml = btn.innerHTML;
            
            // Validate required fields
            const requiredFields = ['driver', 'host', 'port', 'database', 'username'];
            for (let field of requiredFields) {
                if (!document.getElementById(field).value) {
                    showToast('error', 'Gagal', `Kolom ${field} harus diisi sebelum melakukan test!`);
                    return;
                }
            }

            btn.disabled = true;
            btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Testing...';
            
            const formData = new FormData(form);
            const data = Object.fromEntries(formData.entries());
            
            // Hapus _method jika ada agar request tidak dioverride menjadi PUT oleh Laravel
            delete data._method;

            try {
                const response = await fetch('{{ route("settings.database-connections.test-direct") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify(data)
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
        });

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
                    <button class="alert-close" onclick="this.closest('.modern-alert').remove()">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div class="alert-progress"></div>
            `;
            container.appendChild(alert);
            
            setTimeout(() => {
                if (alert.parentNode) {
                    alert.style.opacity = '0';
                    alert.style.transform = 'translateX(100%)';
                    setTimeout(() => alert.remove(), 300);
                }
            }, 5000);
        }
    </script>
    @endpush
@endsection
