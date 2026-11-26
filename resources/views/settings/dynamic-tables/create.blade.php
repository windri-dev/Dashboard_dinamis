@extends('layouts.app')

@section('title', 'Tambah Tabel Dinamis')

@section('content')

<div class="container-fluid">
    <div class="roles-header">
        <div>
            <h1 class="h3 mb-0 text-gray-800">Tambah Tabel Dinamis</h1>
            <p class="mb-0 text-muted">Buat tabel baru untuk menyimpan data</p>
        </div>
        <a href="{{ route('settings.dynamic-tables.index') }}" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> Kembali
        </a>
    </div>

    <div class="row">
        <div class="col-lg-8">
            <div class="card shadow">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Form Tabel Baru</h6>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('settings.dynamic-tables.store') }}" id="create-table-form">
                        @csrf
                        
                        <div class="form-group mb-4">
                            <label class="form-label d-block">Mode Pembuatan</label>
                            <div class="btn-group btn-group-toggle d-flex" data-toggle="buttons">
                                <label class="btn btn-outline-primary active flex-fill">
                                    <input type="radio" name="creation_mode" value="new" checked autocomplete="off"> 
                                    <i class="fas fa-plus-circle"></i> Buat Tabel Baru
                                </label>
                                <label class="btn btn-outline-primary flex-fill">
                                    <input type="radio" name="creation_mode" value="existing" autocomplete="off"> 
                                    <i class="fas fa-search-database"></i> Gunakan Tabel Eksisting
                                </label>
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="database_connection_id" class="form-label">Koneksi Database <span class="text-danger">*</span></label>
                            <select class="form-control @error('database_connection_id') is-invalid @enderror" 
                                    id="database_connection_id" name="database_connection_id" required>
                                <option value="">Pilih Koneksi...</option>
                                <option value="default" {{ old('database_connection_id') == 'default' ? 'selected' : '' }}>Default (Database Lokal)</option>
                                @foreach($connections as $conn)
                                    <option value="{{ $conn->id }}" {{ old('database_connection_id') == $conn->id ? 'selected' : '' }}>
                                        {{ $conn->name }} ({{ $conn->host }})
                                    </option>
                                @endforeach
                            </select>
                            <small class="text-muted">Pilih server tempat tabel berada.</small>
                            @error('database_connection_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div id="section-table-selection" style="display: none;">
                            <div class="form-group">
                                <label for="table_name_select" class="form-label">Pilih Tabel <span class="text-danger">*</span></label>
                                <select class="form-control @error('table_name') is-invalid @enderror" 
                                        id="table_name_select" name="table_name">
                                    <option value="">-- Menunggu Koneksi --</option>
                                </select>
                                <div id="table-loader" style="display: none;" class="mt-2 text-info">
                                    <i class="fas fa-spinner fa-spin"></i> Mengambil daftar tabel...
                                </div>
                                @error('table_name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="name" class="form-label">
                                Nama Tampilan <span class="text-danger">*</span>
                            </label>
                            <input type="text" class="form-control @error('name') is-invalid @enderror" 
                                    id="name" name="name" value="{{ old('name') }}" required
                                    placeholder="Contoh: Data Pengguna">
                            <small class="text-muted">Nama yang akan muncul di menu dashboard</small>
                            @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="form-group">
                            <label for="description" class="form-label">Deskripsi</label>
                            <textarea class="form-control @error('description') is-invalid @enderror" 
                                    id="description" name="description" rows="3" 
                                    placeholder="Deskripsi singkat tentang kegunaan tabel ini">{{ old('description') }}</textarea>
                            @error('description')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="d-flex gap-2 mt-4">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save"></i> <span id="btn-submit-text">Simpan Tabel</span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        
        <div class="col-lg-4">
            <div class="card shadow" id="preview-card">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-info">Preview Nama Tabel</h6>
                </div>
                <div class="card-body">
                    <p class="mb-2"><strong>Database Table:</strong></p>
                    <code id="table-preview">dyn_nama_tabel</code>
                    <hr>
                    <small class="text-muted" id="preview-hint">
                        Nama tabel di database akan menggunakan prefix "dyn_" 
                        dan format snake_case
                    </small>
                </div>
            </div>
            
            <div class="card shadow mt-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-success">Langkah Selanjutnya</h6>
                </div>
                <div class="card-body">
                    <ol class="mb-0" id="steps-list">
                        <li class="mb-2">Tentukan mode pembuatan (Baru/Eksisting)</li>
                        <li class="mb-2">Pilih koneksi database</li>
                        <li class="mb-2">Simpan untuk mendaftarkan tabel</li>
                        <li>Dashboard akan otomatis membaca struktur kolom</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('create-table-form');
    const nameInput = document.getElementById('name');
    const tablePreview = document.getElementById('table-preview');
    const connSelect = document.getElementById('database_connection_id');
    const tableSelect = document.getElementById('table_name_select');
    const sectionTableSelect = document.getElementById('section-table-selection');
    const tableLoader = document.getElementById('table-loader');
    const previewCard = document.getElementById('preview-card');
    const submitBtnText = document.getElementById('btn-submit-text');
    
    // Mode toggling
    const modeRadios = document.querySelectorAll('input[name="creation_mode"]');
    modeRadios.forEach(radio => {
        radio.addEventListener('change', function() {
            if (this.value === 'existing') {
                sectionTableSelect.style.display = 'block';
                previewCard.style.display = 'none';
                submitBtnText.textContent = 'Daftarkan Tabel';
                tableSelect.setAttribute('required', 'required');
                fetchTables();
            } else {
                sectionTableSelect.style.display = 'none';
                previewCard.style.display = 'block';
                submitBtnText.textContent = 'Simpan Tabel';
                tableSelect.removeAttribute('required');
            }
        });
    });

    // Fetch tables when connection changes
    connSelect.addEventListener('change', fetchTables);

    function fetchTables() {
        const mode = document.querySelector('input[name="creation_mode"]:checked').value;
        if (mode !== 'existing' || !connSelect.value) return;

        tableSelect.innerHTML = '<option value="">-- Loading... --</option>';
        tableLoader.style.display = 'block';

        fetch(`{{ route('settings.dynamic-tables.fetch-existing') }}?connection_id=${connSelect.value}`)
            .then(response => response.json())
            .then(data => {
                tableLoader.style.display = 'none';
                if (data.success) {
                    let html = '<option value="">Pilih Tabel...</option>';
                    data.tables.forEach(table => {
                        html += `<option value="${table}">${table}</option>`;
                    });
                    tableSelect.innerHTML = html;
                } else {
                    tableSelect.innerHTML = `<option value="">Error: ${data.message}</option>`;
                }
            })
            .catch(error => {
                tableLoader.style.display = 'none';
                tableSelect.innerHTML = '<option value="">Gagal mengambil data</option>';
            });
    }
    
    // Name to table name preview
    nameInput.addEventListener('input', function() {
        const name = this.value || 'nama_tabel';
        const tableName = 'dyn_' + name.toLowerCase()
            .replace(/[^a-z0-9]/g, '_')
            .replace(/_+/g, '_')
            .replace(/^_|_$/g, '');
        tablePreview.textContent = tableName;
    });
});
</script>

@endsection