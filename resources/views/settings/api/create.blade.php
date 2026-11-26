@extends('layouts.app')

@section('title', 'Tambah API Endpoint')

@section('content')
<div class="container-fluid">
    
    <!-- Debug Information -->
    @if(config('app.debug'))
    <div class="alert alert-info">
        <strong>Debug Info:</strong><br>
        - Dynamic Tables Count: {{ count($dynamicTables ?? []) }}<br>
        - Permissions Count: {{ count($permissions ?? []) }}<br>
        - Actions Count: {{ count($actions ?? []) }}<br>
        - User ID: {{ auth()->id() }}<br>
        - User Role: {{ auth()->user()->role_id ?? 'N/A' }}
    </div>
    @endif
    
    <!-- Show any errors -->
    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif
    
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <h3 class="card-title mb-0">
                        <i class="fas fa-plus me-2"></i>
                        Tambah API Endpoint
                    </h3>
                </div>
                <form action="{{ route('settings.api.store') }}" method="POST">
                    @csrf
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="name" class="form-label">Nama API <span class="text-danger">*</span></label>
                                    <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror" 
                                        value="{{ old('name') }}" required>
                                    @error('name')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="slug" class="form-label">Slug <span class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <input type="text" name="slug" id="slug" class="form-control @error('slug') is-invalid @enderror" 
                                            value="{{ old('slug') }}" required>
                                        <button type="button" class="btn btn-outline-secondary" id="clearSlugBtn" title="Clear Slug">
                                            <i class="fas fa-eraser"></i>
                                        </button>
                                        <button type="button" class="btn btn-outline-primary" id="refreshSlugBtn" title="Refresh Slug">
                                            <i class="fas fa-sync-alt"></i>
                                        </button>
                                    </div>
                                    @error('slug')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                    <div class="form-text">
                                        <div id="slug-preview" class="text-primary fw-bold">{{ url('/settings/api/') }}/</div>
                                        <div id="slug-status" class="mt-1"></div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                                <div class="mb-3">
                                    <label for="method" class="form-label">HTTP Method <span class="text-danger">*</span></label>
                                    <select name="method" id="method" class="form-select @error('method') is-invalid @enderror" required>
                                        <option value="">-- Pilih Method --</option>
                                        <option value="GET" {{ old('method') == 'GET' ? 'selected' : '' }}>GET</option>
                                        <option value="POST" {{ old('method') == 'POST' ? 'selected' : '' }}>POST</option>
                                        <option value="PUT" {{ old('method') == 'PUT' ? 'selected' : '' }}>PUT</option>
                                        <option value="DELETE" {{ old('method') == 'DELETE' ? 'selected' : '' }}>DELETE</option>
                                    </select>
                                    @error('method')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="endpoint" class="form-label">Endpoint <span class="text-danger">*</span></label>
                                    <input type="text" name="endpoint" id="endpoint" class="form-control @error('endpoint') is-invalid @enderror" 
                                           value="{{ old('endpoint') }}" placeholder="api/dynamic/table_name" required>
                                    @error('endpoint')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                    <small class="text-muted">Contoh: api/dynamic/users, api/dynamic/products/{id}</small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="table_name" class="form-label">Target Table <span class="text-danger">*</span></label>
                                    <select name="table_name" id="table_name" class="form-select @error('table_name') is-invalid @enderror" required>
                                        <option value="">-- Pilih Tabel --</option>
                                        @foreach($dynamicTables as $table)
                                            <option value="{{ $table->table_name }}" {{ old('table_name') == $table->table_name ? 'selected' : '' }}>
                                                {{ $table->name }} ({{ $table->table_name }})
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('table_name')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="permission_id" class="form-label">Permission (Opsional)</label>
                            <select name="permission_id" id="permission_id" class="form-select @error('permission_id') is-invalid @enderror">
                                <option value="">-- Tanpa Permission Khusus --</option>
                                @foreach($permissions as $permission)
                                    <option value="{{ $permission->id }}" {{ old('permission_id') == $permission->id ? 'selected' : '' }}>
                                        {{ $permission->menu->name ?? 'N/A' }}.{{ $permission->action->slug ?? 'N/A' }}
                                    </option>
                                @endforeach
                            </select>
                            @error('permission_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <small class="text-muted">Jika kosong, API akan menggunakan middleware ApiGuard saja</small>
                        </div>

                        <div class="mb-3">
                            <label for="description" class="form-label">Deskripsi</label>
                            <textarea name="description" id="description" class="form-control @error('description') is-invalid @enderror" 
                                      rows="3">{{ old('description') }}</textarea>
                            @error('description')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-4" id="column_selection_wrapper" style="display: none;">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <label class="form-label mb-0">
                                    Pilih Kolom yang Diizinkan (Akses Data)
                                    <span class="badge bg-primary ms-2" id="column_counter">0 Terpilih</span>
                                </label>
                                <div class="btn-group btn-group-sm">
                                    <button type="button" class="btn btn-outline-primary" id="selectAllColumns">
                                        <i class="fas fa-check-double me-1"></i> Pilih Semua
                                    </button>
                                    <button type="button" class="btn btn-outline-secondary" id="deselectAllColumns">
                                        <i class="fas fa-times me-1"></i> Hapus Semua
                                    </button>
                                </div>
                            </div>

                            <!-- Search Filter for Columns -->
                            <div class="input-group input-group-sm mb-2 shadow-sm">
                                <span class="input-group-text bg-white border-end-0">
                                    <i class="fas fa-search text-muted"></i>
                                </span>
                                <input type="text" id="searchColumns" class="form-control border-start-0" placeholder="Cari nama kolom...">
                            </div>

                            <div class="card border shadow-sm">
                                <div class="card-body p-3">
                                    <div class="selection-grid overflow-auto" id="column_checkboxes" style="max-height: 350px;">
                                        <!-- Columns will be populated here via JavaScript -->
                                    </div>
                                    <div id="no_columns_found" class="text-center py-4 text-muted d-none">
                                        <i class="fas fa-search mb-2 d-block h3 opacity-50"></i>
                                        <div>Kolom tidak ditemukan</div>
                                    </div>
                                    <div class="mt-3 p-2 bg-light rounded border-start border-4 border-info">
                                        <small class="text-muted">
                                            <i class="fas fa-info-circle me-1"></i> 
                                            <strong>Tips:</strong> Jika tidak ada kolom yang dipilih, API secara otomatis akan menampilkan <strong>semua kolom</strong>.
                                        </small>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label d-block text-uppercase small fw-bold text-muted">Konfigurasi Pagination (Meta Data)</label>
                            <div class="card border shadow-sm">
                                <div class="card-body p-3">
                                    <div class="form-check form-switch mb-4 pb-3 border-bottom">
                                        <input class="form-check-input" type="checkbox" name="pagination_settings[enabled]" value="1" id="meta_enabled" checked>
                                        <label class="form-check-label fw-bold h6 mb-0" for="meta_enabled">Sertakan Objek "meta" dalam Response</label>
                                        <div class="form-text mt-1">Mengirimkan informasi metadata seperti total data, halaman saat ini, dll.</div>
                                    </div>
                                    
                                    <div id="meta_fields_wrapper">
                                        <p class="small fw-bold text-primary mb-3">Field Metadata yang Aktif:</p>
                                        <div class="selection-grid">
                                            @foreach([
                                                'current_page' => 'Current Page', 
                                                'last_page' => 'Last Page', 
                                                'per_page' => 'Items Per Page', 
                                                'total' => 'Total Records', 
                                                'next_page_url' => 'Next Page URL', 
                                                'prev_page_url' => 'Prev Page URL'
                                            ] as $field => $label)
                                                <div class="selection-tile transition-all">
                                                    <input class="form-check-input meta-field-checkbox" type="checkbox" 
                                                           name="pagination_settings[fields][]" value="{{ $field }}" 
                                                           id="meta_{{ $field }}" checked>
                                                    <label class="tile-label mb-0" for="meta_{{ $field }}">
                                                        {{ $label }}
                                                    </label>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <hr>

                        <h5><i class="fas fa-shield-alt me-2"></i>Pengaturan Keamanan</h5>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-check mb-3">
                                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active" 
                                           {{ old('is_active', true) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="is_active">
                                        API Aktif
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-check mb-3">
                                    <input class="form-check-input" type="checkbox" name="use_ip_restriction" value="1" id="use_ip_restriction"
                                           {{ old('use_ip_restriction') ? 'checked' : '' }}>
                                    <label class="form-check-label" for="use_ip_restriction">
                                        Gunakan IP Restriction
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div class="row" id="ip_section" style="{{ old('use_ip_restriction') ? '' : 'display: none;' }}">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="ip_whitelist" class="form-label">IP Whitelist</label>
                                    <textarea name="ip_whitelist" id="ip_whitelist" class="form-control @error('ip_whitelist') is-invalid @enderror" 
                                              rows="3" placeholder="192.168.1.1&#10;10.0.0.0/8&#10;203.0.113.0/24">{{ old('ip_whitelist') }}</textarea>
                                    @error('ip_whitelist')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                    <small class="text-muted">Satu IP/CIDR per baris. Jika kosong, semua IP diizinkan</small>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="ip_blacklist" class="form-label">IP Blacklist</label>
                                    <textarea name="ip_blacklist" id="ip_blacklist" class="form-control @error('ip_blacklist') is-invalid @enderror" 
                                              rows="3" placeholder="192.168.1.100&#10;203.0.113.50">{{ old('ip_blacklist') }}</textarea>
                                    @error('ip_blacklist')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                    <small class="text-muted">IP yang diblokir (prioritas lebih tinggi dari whitelist)</small>
                                </div>
                            </div>
                        </div>

                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" name="use_rate_limit" value="1" id="use_rate_limit"
                                   {{ old('use_rate_limit') ? 'checked' : '' }}>
                            <label class="form-check-label" for="use_rate_limit">
                                Gunakan Rate Limiting
                            </label>
                        </div>

                        <div class="row" id="rate_section" style="{{ old('use_rate_limit') ? '' : 'display: none;' }}">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="rate_limit_max" class="form-label">Max Requests</label>
                                    <input type="number" name="rate_limit_max" id="rate_limit_max" 
                                           class="form-control @error('rate_limit_max') is-invalid @enderror" 
                                           value="{{ old('rate_limit_max', 60) }}" min="1">
                                    @error('rate_limit_max')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="rate_limit_period" class="form-label">Period (detik)</label>
                                    <input type="number" name="rate_limit_period" id="rate_limit_period" 
                                           class="form-control @error('rate_limit_period') is-invalid @enderror" 
                                           value="{{ old('rate_limit_period', 60) }}" min="1">
                                    @error('rate_limit_period')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Simpan API Endpoint
                        </button>
                        <button type="button" class="btn btn-success" id="testFillBtn">
                            <i class="fas fa-magic"></i> Test Fill Form
                        </button>
                        <a href="{{ route('settings.api.index') }}" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Kembali
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Live Preview Section -->
<div class="row mt-4 mb-5" id="preview_section" style="display: none;">
    <div class="col-12">
        <div class="card shadow-sm border-info">
            <div class="card-header bg-info text-white d-flex justify-content-between align-items-center">
                <h5 class="card-title mb-0">
                    <i class="fas fa-eye me-2"></i> Live Preview Data API
                </h5>
                <span class="badge bg-light text-info" id="preview_status">Siap</span>
            </div>
            <div class="card-body">
                <p class="text-muted small mb-3">
                    <i class="fas fa-info-circle me-1"></i> Preview ini menunjukkan 5 baris pertama data sampel berdasarkan tabel dan kolom yang Anda pilih.
                </p>
                <ul class="nav nav-tabs mb-3" id="previewTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="json-tab" data-bs-toggle="tab" data-bs-target="#json-preview-container" type="button" role="tab">JSON Response</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="table-tab" data-bs-toggle="tab" data-bs-target="#table-preview-container" type="button" role="tab">Table View</button>
                    </li>
                </ul>
                <div class="tab-content" id="previewTabsContent">
                    <div class="tab-pane fade show active" id="json-preview-container" role="tabpanel">
                        <div class="position-relative">
                            <button class="btn btn-sm btn-outline-light position-absolute top-0 end-0 m-2" onclick="copyJsonPreview()">
                                <i class="fas fa-copy"></i>
                            </button>
                            <pre class="bg-dark text-light p-3 rounded" style="max-height: 400px; overflow: auto;"><code id="json_code">{}</code></pre>
                        </div>
                    </div>
                    <div class="tab-pane fade" id="table-preview-container" role="tabpanel">
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered table-hover" id="preview_table">
                                <thead class="table-light">
                                    <tr id="preview_table_head"></tr>
                                </thead>
                                <tbody id="preview_table_body"></tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Setup auto-fill slug functionality
    setupApiSlugAutoFill();
    
    // Test Fill Button
    document.getElementById('testFillBtn').addEventListener('click', function() {
        // Fill form with test data
        document.getElementById('name').value = 'Test API Endpoint';
        document.getElementById('slug').value = 'test-api-endpoint';
        document.getElementById('method').value = 'GET';
        document.getElementById('endpoint').value = 'api/dynamic/test';
        
        // Select first table if available
        const tableSelect = document.getElementById('table_name');
        if (tableSelect.options.length > 1) {
            tableSelect.selectedIndex = 1; // Select first actual table (skip "-- Pilih Tabel --")
        }
        
        document.getElementById('description').value = 'This is a test API endpoint for debugging.';
        document.getElementById('is_active').checked = true;
        
        Toast.success('Form berhasil diisi dengan data test!');
    });

    // Auto-generate endpoint based on table selection
    document.getElementById('table_name').addEventListener('change', function() {
        const tableName = this.value;
        const method = document.getElementById('method').value;
        
        if (tableName && method) {
            let endpoint = `api/dynamic/${tableName}`;
            if (method === 'GET' && document.getElementById('endpoint').value.includes('{id}')) {
                endpoint += '/{id}';
            } else if (['PUT', 'DELETE'].includes(method)) {
                endpoint += '/{id}';
            }
            document.getElementById('endpoint').value = endpoint;
        }
    });

    // Auto-update endpoint when method changes
    document.getElementById('method').addEventListener('change', function() {
        const method = this.value;
        const tableName = document.getElementById('table_name').value;
        
        if (tableName && method) {
            let endpoint = `api/dynamic/${tableName}`;
            if (['PUT', 'DELETE'].includes(method) || 
                (method === 'GET' && document.getElementById('endpoint').value.includes('{id}'))) {
                endpoint += '/{id}';
            }
            document.getElementById('endpoint').value = endpoint;
        }
    });

    // Toggle IP section
    const useIpRestriction = document.getElementById('use_ip_restriction');
    if (useIpRestriction) {
        useIpRestriction.addEventListener('change', function() {
            document.getElementById('ip_section').style.display = this.checked ? 'block' : 'none';
        });
    }

    // Toggle Rate section
    const useRateLimit = document.getElementById('use_rate_limit');
    if (useRateLimit) {
        useRateLimit.addEventListener('change', function() {
            document.getElementById('rate_section').style.display = this.checked ? 'block' : 'none';
        });
    }

    // --- Column Selection Logic ---
    const tableSelect = document.getElementById('table_name');
    const columnWrapper = document.getElementById('column_selection_wrapper');
    const columnContainer = document.getElementById('column_checkboxes');

    tableSelect.addEventListener('change', function() {
        const tableName = this.value;
        console.log(`Create API: Table changed to ${tableName}`);
        if (!tableName) {
            columnWrapper.style.display = 'none';
            columnContainer.innerHTML = '';
            return;
        }

        // Fetch columns
        const urlTemplate = "{{ route('settings.api.get-columns', ['tableName' => 'TABLE_NAME']) }}";
        fetch(urlTemplate.replace('TABLE_NAME', tableName))
            .then(response => {
                console.log(`Create API: Fetch Status: ${response.status}`);
                return response.json();
            })
            .then(data => {
                console.log('Create API: Data received:', data);
                if (data.success && data.columns) {
                    columnWrapper.style.display = 'block';
                    columnContainer.innerHTML = '';
                    
                    data.columns.forEach(column => {
                        const tile = document.createElement('div');
                        tile.className = 'selection-tile transition-all column-item';
                        tile.dataset.name = column.toLowerCase();
                        tile.innerHTML = `
                            <input class="form-check-input column-checkbox" type="checkbox" name="allowed_columns[]" value="${column}" id="col_${column}">
                            <label class="tile-label mb-0" for="col_${column}" title="${column}">${column}</label>
                        `;
                        columnContainer.appendChild(tile);
                    });

                    // Add change event listeners to checkboxes
                    document.querySelectorAll('.column-checkbox').forEach(cb => {
                        cb.addEventListener('change', updateColumnCounter);
                    });
                    
                    updateColumnCounter();
                }
            })
            .catch(error => {
                console.error('Create API: Error fetching columns:', error);
                Toast.error('Gagal mengambil kolom dari tabel');
                columnWrapper.style.display = 'none';
            });
    });

    // Search columns functionality
    document.getElementById('searchColumns').addEventListener('keyup', function() {
        const query = this.value.toLowerCase();
        const items = document.querySelectorAll('.column-item');
        let foundAny = false;

        items.forEach(item => {
            if (item.dataset.name.includes(query)) {
                item.classList.remove('d-none');
                foundAny = true;
            } else {
                item.classList.add('d-none');
            }
        });

        document.getElementById('no_columns_found').classList.toggle('d-none', foundAny);
    });

    // Update Counter Function
    function updateColumnCounter() {
        const total = document.querySelectorAll('.column-checkbox').length;
        const selected = document.querySelectorAll('.column-checkbox:checked').length;
        const counter = document.getElementById('column_counter');
        
        if (counter) {
            counter.textContent = `${selected} dari ${total} Terpilih`;
            counter.className = selected > 0 ? 'badge bg-success ms-2' : 'badge bg-primary ms-2';
        }
    }

    // Select/Deselect All Columns
    document.getElementById('selectAllColumns').addEventListener('click', function() {
        // Only select visible checkboxes
        document.querySelectorAll('.column-item:not(.d-none) .column-checkbox').forEach(cb => cb.checked = true);
        updateColumnCounter();
    });

    document.getElementById('deselectAllColumns').addEventListener('click', function() {
        // Only deselect visible checkboxes
        document.querySelectorAll('.column-item:not(.d-none) .column-checkbox').forEach(cb => cb.checked = false);
        updateColumnCounter();
    });

    // Toggle Meta Fields
    const metaEnabled = document.getElementById('meta_enabled');
    const metaFieldsWrapper = document.getElementById('meta_fields_wrapper');
    
    if (metaEnabled && metaFieldsWrapper) {
        metaEnabled.addEventListener('change', function() {
            metaFieldsWrapper.style.opacity = this.checked ? '1' : '0.5';
            metaFieldsWrapper.style.pointerEvents = this.checked ? 'auto' : 'none';
            updatePreview();
        });
    }

    // Attach preview updates to form inputs
    ['method', 'table_name'].forEach(id => {
        document.getElementById(id).addEventListener('change', updatePreview);
    });

    // Delegated event for column checkboxes
    columnContainer.addEventListener('change', function(e) {
        if (e.target.classList.contains('column-checkbox')) {
            updatePreview();
        }
    });

    // Meta checkboxes change
    document.querySelectorAll('input[name="pagination_settings[fields][]"]').forEach(cb => {
        cb.addEventListener('change', updatePreview);
    });

    async function updatePreview() {
        const tableName = document.getElementById('table_name').value;
        const previewSection = document.getElementById('preview_section');
        const previewStatus = document.getElementById('preview_status');

        if (!tableName) {
            previewSection.style.display = 'none';
            return;
        }

        previewSection.style.display = 'block';
        previewStatus.textContent = 'Memuat...';
        previewStatus.className = 'badge bg-warning text-dark';

        // Collect current settings
        const allowedColumns = Array.from(document.querySelectorAll('.column-checkbox:checked')).map(cb => cb.value);
        const metaEnabled = document.getElementById('meta_enabled').checked;
        const metaFields = Array.from(document.querySelectorAll('input[name="pagination_settings[fields][]"]:checked')).map(cb => cb.value);

        const payload = {
            table_name: tableName,
            allowed_columns: allowedColumns,
            pagination_settings: {
                enabled: metaEnabled,
                fields: metaFields
            },
            _token: '{{ csrf_token() }}'
        };

        try {
            const response = await fetch("{{ route('settings.api.preview') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify(payload)
            });

            const result = await response.json();

            if (result.success) {
                // Update JSON
                document.getElementById('json_code').textContent = JSON.stringify(result, null, 4);
                
                // Update Table
                const head = document.getElementById('preview_table_head');
                const body = document.getElementById('preview_table_body');
                head.innerHTML = '';
                body.innerHTML = '';

                if (result.data && result.data.length > 0) {
                    const columns = Object.keys(result.data[0]);
                    columns.forEach(col => {
                        const th = document.createElement('th');
                        th.textContent = col;
                        head.appendChild(th);
                    });

                    result.data.forEach(row => {
                        const tr = document.createElement('tr');
                        columns.forEach(col => {
                            const td = document.createElement('td');
                            td.textContent = row[col];
                            tr.appendChild(td);
                        });
                        body.appendChild(tr);
                    });
                } else {
                    body.innerHTML = '<tr><td colspan="100" class="text-center">Tidak ada data untuk ditampilkan</td></tr>';
                }

                previewStatus.textContent = 'Terupdate';
                previewStatus.className = 'badge bg-light text-info';
            } else {
                previewStatus.textContent = 'Gagal';
                previewStatus.className = 'badge bg-danger';
                console.error('Preview Error:', result.message);
            }
        } catch (error) {
            previewStatus.textContent = 'Error';
            previewStatus.className = 'badge bg-danger';
            console.error('Fetch error:', error);
        }
    }

    window.copyJsonPreview = function() {
        const jsonText = document.getElementById('json_code').textContent;
        navigator.clipboard.writeText(jsonText).then(() => {
            Toast.success('JSON berhasil disalin!');
        });
    };
});

function setupApiSlugAutoFill() {
    const nameInput = document.getElementById('name');
    const slugInput = document.getElementById('slug');
    const clearBtn = document.getElementById('clearSlugBtn');
    const refreshBtn = document.getElementById('refreshSlugBtn');
    const slugPreview = document.getElementById('slug-preview');
    const slugStatus = document.getElementById('slug-status');

    let isAutoGenerating = true; // Flag to track if auto-generation is active

    // Auto-generate slug when typing in name field
    nameInput.addEventListener('input', function() {
        if (isAutoGenerating) {
            const generatedSlug = generateSlugFromName(this.value);
            slugInput.value = generatedSlug;
            updateSlugPreview(generatedSlug);
            showSlugNotification('Slug dibuat otomatis dari nama API', 'success');
        }
    });

    // Manual slug input - disable auto-generation
    slugInput.addEventListener('input', function() {
        isAutoGenerating = false;
        updateSlugPreview(this.value);
        
        if (this.value.trim() === '') {
            showSlugNotification('Slug kosong - auto-generation akan aktif lagi', 'warning');
            isAutoGenerating = true;
        } else {
            showSlugNotification('Slug diatur manual - auto-generation dinonaktifkan', 'info');
        }
    });

    // Clear button functionality
    clearBtn.addEventListener('click', function() {
        slugInput.value = '';
        updateSlugPreview('');
        showSlugNotification('Slug dikosongkan - auto-generation aktif kembali', 'info');
        isAutoGenerating = true;
        slugInput.focus();
    });

    // Refresh button functionality
    refreshBtn.addEventListener('click', function() {
        const nameValue = nameInput.value.trim();
        if (nameValue) {
            const newSlug = generateSlugFromName(nameValue);
            slugInput.value = newSlug;
            updateSlugPreview(newSlug);
            showSlugNotification('Slug di-refresh dari nama API', 'success');
            isAutoGenerating = true;
        } else {
            showSlugNotification('Masukkan nama API terlebih dahulu', 'warning');
            nameInput.focus();
        }
    });

    // Initialize preview
    updateSlugPreview(slugInput.value);
}

function generateSlugFromName(name) {
    if (!name || name.trim() === '') return '';
    
    return name.toLowerCase()
        .trim()
        .replace(/[^\w\s-]/g, '')           // Remove special characters except dash and underscore
        .replace(/[\s_]+/g, '-')            // Replace spaces and underscores with single dash
        .replace(/-+/g, '-')                // Replace multiple dashes with single dash
        .replace(/^-|-$/g, '');             // Remove leading/trailing dashes
}

function updateSlugPreview(slug) {
    const preview = document.getElementById('slug-preview');
    const baseUrl = '{{ url("/settings/api/") }}/';
    
    if (slug && slug.trim() !== '') {
        preview.innerHTML = `${baseUrl}<span class="text-success fw-bold">${slug}</span>`;
    } else {
        preview.innerHTML = `${baseUrl}<span class="text-muted">[slug-akan-muncul-disini]</span>`;
    }
}

function showSlugNotification(message, type = 'info') {
    Toast.show(message, type);
}
</script>
@endsection