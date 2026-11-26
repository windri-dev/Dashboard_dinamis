@extends('layouts.app')

@section('content')
<div class="container-fluid px-4">
    <div class="row justify-content-center mt-5">
        <div class="col-md-6">
            <div class="card shadow-lg border-0">
                <div class="card-header bg-warning text-white">
                    <h4 class="mb-0">
                        <i class="bi bi-shield-lock"></i> Verifikasi 2FA Diperlukan
                    </h4>
                </div>
                <div class="card-body p-4">
                    <!-- Alert Info -->
                    <div class="alert alert-info" role="alert">
                        <i class="bi bi-info-circle"></i>
                        <strong>Perubahan Role Memerlukan Verifikasi</strong>
                        <p class="mb-0 mt-2">Anda akan mengubah role user. Untuk keamanan, silakan masukkan kode 2FA Anda.</p>
                    </div>

                    <!-- Detail Perubahan -->
                    <div class="card mb-4 bg-light">
                        <div class="card-body">
                            <h6 class="card-title text-muted mb-3">Detail Perubahan:</h6>
                            <table class="table table-sm table-borderless mb-0">
                                <tr>
                                    <td class="fw-bold" style="width: 120px;">User:</td>
                                    <td>{{ $user->nama }} ({{ $user->username }})</td>
                                </tr>
                                <tr>
                                    <td class="fw-bold">Role Lama:</td>
                                    <td>
                                        <span class="badge bg-secondary">{{ $user->role->role ?? 'N/A' }}</span>
                                    </td>
                                </tr>
                                <tr>
                                    <td class="fw-bold">Role Baru:</td>
                                    <td>
                                        <span class="badge bg-primary">{{ $newRole->role }}</span>
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>

                    <!-- Error Messages -->
                    @if(session('error'))
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="bi bi-exclamation-triangle"></i> {{ session('error') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    @if($errors->any())
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="bi bi-exclamation-triangle"></i>
                            <ul class="mb-0">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    <!-- Form Verifikasi 2FA -->
                    <form action="{{ route('settings.users.verify-role-change.submit') }}" method="POST">
                        @csrf
                        
                        <div class="mb-4">
                            <label for="code" class="form-label fw-bold">
                                <i class="bi bi-key"></i> Kode 2FA (6 Digit)
                            </label>
                            <input 
                                type="text" 
                                class="form-control form-control-lg text-center @error('code') is-invalid @enderror" 
                                id="code" 
                                name="code" 
                                placeholder="000000"
                                maxlength="6"
                                pattern="[0-9]{6}"
                                inputmode="numeric"
                                autocomplete="off"
                                autofocus
                                required
                            >
                            @error('code')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <small class="form-text text-muted">
                                Masukkan kode 6 digit dari aplikasi Google Authenticator Anda
                            </small>
                        </div>

                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-success btn-lg">
                                <i class="bi bi-check-circle"></i> Verifikasi & Update Role
                            </button>
                        </div>
                    </form>

                    <!-- Tombol Cancel -->
                    <form action="{{ route('settings.users.cancel-role-change') }}" method="POST" class="mt-3">
                        @csrf
                        <div class="d-grid">
                            <button type="submit" class="btn btn-outline-secondary">
                                <i class="bi bi-x-circle"></i> Batal
                            </button>
                        </div>
                    </form>

                    <!-- Session Timeout Warning -->
                    <div class="alert alert-warning mt-3 mb-0" role="alert">
                        <small>
                            <i class="bi bi-clock"></i> 
                            Session verifikasi ini akan expired dalam 10 menit
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // Auto-focus pada input code
    document.addEventListener('DOMContentLoaded', function() {
        const codeInput = document.getElementById('code');
        
        // Hanya terima angka
        codeInput.addEventListener('input', function(e) {
            this.value = this.value.replace(/[^0-9]/g, '');
        });
        
        // Auto-submit ketika 6 digit sudah diisi (optional)
        codeInput.addEventListener('input', function(e) {
            if (this.value.length === 6) {
                // Uncomment baris berikut jika ingin auto-submit
                // this.form.submit();
            }
        });
    });
</script>
@endsection
