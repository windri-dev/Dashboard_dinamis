@extends('layouts.app')

@section('title', 'Kelola API Endpoints')

@section('content')
    {{-- Alert Container --}}
    <div id="alertContainer" class="alert-container">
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

    {{-- Page Content --}}
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h3 class="card-title mb-0">
                        <i class="fas fa-code me-2"></i>
                        Kelola API Endpoints
                    </h3>
                    <div>
                        <button type="button" class="btn btn-success btn-sm me-2" onclick="openModal('generateModal')">
                            <i class="fas fa-magic"></i> Generate APIs
                        </button>
                        <a href="{{ route('settings.api.create') }}" class="btn btn-primary btn-sm">
                            <i class="fas fa-plus"></i> Tambah API
                        </a>
                    </div>
                </div>

                {{-- Statistics Cards --}}
                {{-- <div class="card-body border-bottom">
                    <div class="row text-center">
                        <div class="col-md-4 mb-2">
                            <div class="d-flex align-items-center justify-content-center">
                                <div class="me-3">
                                    <i class="fas fa-code fa-2x text-primary"></i>
                                </div>
                                <div>
                                    <h5 class="mb-0">{{ $totalApis }}</h5>
                                    <small class="text-muted">Total APIs</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-2">
                            <div class="d-flex align-items-center justify-content-center">
                                <div class="me-3">
                                    <i class="fas fa-check-circle fa-2x text-success"></i>
                                </div>
                                <div>
                                    <h5 class="mb-0">{{ $activeApis }}</h5>
                                    <small class="text-muted">Active APIs</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-2">
                            <div class="d-flex align-items-center justify-content-center">
                                <div class="me-3">
                                    <i class="fas fa-table fa-2x text-info"></i>
                                </div>
                                <div>
                                    <h5 class="mb-0">{{ $totalTables }}</h5>
                                    <small class="text-muted">Connected Tables</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div> --}}

                {{-- Simple Search Box --}}
                @if($apiEndpoints->count() > 0)
                <div class="card-body border-bottom">
                    <form method="GET" action="{{ route('settings.api.index') }}" class="row g-3">
                        <div class="col-md-8">
                            <div class="input-group">
                                <span class="input-group-text">
                                    <i class="fas fa-search"></i>
                                </span>
                                <input type="text" 
                                    class="form-control" 
                                    name="search" 
                                    value="{{ request('search') }}" 
                                    placeholder="Cari berdasarkan nama API, endpoint, atau tabel..."
                                    autocomplete="off">
                                @if(request('search'))
                                    <a href="{{ route('settings.api.index') }}" class="btn btn-outline-secondary">
                                        <i class="fas fa-times"></i>
                                    </a>
                                @endif
                            </div>
                        </div>
                        <div class="col-md-4">
                            <button type="submit" class="btn btn-primary me-2">
                                <i class="fas fa-search"></i> Cari
                            </button>
                            @if(request('search'))
                                <a href="{{ route('settings.api.index') }}" class="btn btn-secondary">
                                    <i class="fas fa-refresh"></i> Reset
                                </a>
                            @endif
                        </div>
                    </form>
                </div>
                @endif

                <div class="table-wrapper">
                    @if($apiEndpoints->count() > 0)
                        {{-- Show results info --}}
                        @if(request('search'))
                        <div class="card-body border-bottom bg-light">
                            <p class="mb-0 text-muted">
                                <i class="fas fa-info-circle"></i> 
                                Menampilkan {{ $apiEndpoints->count() }} hasil untuk pencarian: 
                                <strong>"{{ request('search') }}"</strong>
                            </p>
                        </div>
                        @endif

                        {{-- Grouped Table Display --}}
                        @forelse($groupedApis as $tableName => $apis)
                            <div class="table-group">
                                {{-- Table Header --}}
                                <div class="table-group-header">
                                    <h5 class="mb-0">
                                        <i class="fas fa-table text-primary"></i>
                                        {{ $tableName ? $tableName : 'APIs Tanpa Tabel' }}
                                        <span class="badge bg-secondary ms-2">{{ $apis->count() }} API</span>
                                    </h5>
                                </div>

                                {{-- APIs for this table --}}
                                <div class="table-responsive">
                                    <table class="table table-hover mb-0">
                                        <thead class="table-light">
                                            <tr>
                                                <th width="25%">Nama API</th>
                                                <th width="30%">Endpoint</th>
                                                <th width="10%">Method</th>
                                                <th width="10%">Status</th>
                                                <th width="10%">Security</th>
                                                <th width="15%">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach($apis as $api)
                                            <tr>
                                                <td>
                                                    <div>
                                                        <strong>{{ $api->name }}</strong>
                                                        @if($api->description)
                                                            <br><small class="text-muted">{{ Str::limit($api->description, 60) }}</small>
                                                        @endif
                                                    </div>
                                                </td>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <code class="bg-light p-1 rounded flex-grow-1 me-2">{{ $api->endpoint }}</code>
                                                        <button type="button" 
                                                                class="btn btn-sm btn-outline-secondary copy-endpoint-btn" 
                                                                data-endpoint="{{ url('') }}/{{ $api->endpoint }}"
                                                                data-bs-toggle="tooltip" 
                                                                title="Copy Full URL">
                                                            <i class="fas fa-copy"></i>
                                                        </button>
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="badge 
                                                        @if($api->method == 'GET') bg-success
                                                        @elseif($api->method == 'POST') bg-warning text-dark
                                                        @elseif($api->method == 'PUT') bg-primary
                                                        @elseif($api->method == 'DELETE') bg-danger
                                                        @endif">
                                                        {{ $api->method }}
                                                    </span>
                                                </td>
                                                <td>
                                                    @if($api->is_active)
                                                        <span class="badge bg-success">
                                                            <i class="fas fa-check"></i> Aktif
                                                        </span>
                                                    @else
                                                        <span class="badge bg-secondary">
                                                            <i class="fas fa-pause"></i> Nonaktif
                                                        </span>
                                                    @endif
                                                </td>
                                                <td>
                                                    @if($api->use_ip_restriction)
                                                        <span class="badge bg-warning text-dark me-1" title="IP Restriction">
                                                            <i class="fas fa-shield-alt"></i>
                                                        </span>
                                                    @endif
                                                    @if($api->use_rate_limit)
                                                        <span class="badge bg-info" title="Rate Limit">
                                                            <i class="fas fa-tachometer-alt"></i>
                                                        </span>
                                                    @endif
                                                    @if(!$api->use_ip_restriction && !$api->use_rate_limit)
                                                        <span class="text-muted">-</span>
                                                    @endif
                                                </td>
                                                <td>
                                                    <div class="btn-group" role="group">
                                                        <a href="{{ route('settings.api.show', $api) }}" class="btn btn-secondary btn-action-card" title="Lihat Detail">
                                                            <i class="fas fa-eye"></i>
                                                        </a>
                                                        <a href="{{ route('settings.api.edit', $api) }}" class="btn btn-primary btn-action-card" title="Edit">
                                                            <i class="fas fa-edit"></i>
                                                        </a>
                                                        <form action="{{ route('settings.api.toggle', $api) }}" method="POST" style="display: inline;">
                                                            @csrf
                                                            @method('PATCH')
                                                            <button type="submit" class="btn btn-outline-{{ $api->is_active ? 'warning' : 'success' }} btn-action-card" 
                                                                    onclick="return confirm('Toggle status API ini?')" 
                                                                    title="{{ $api->is_active ? 'Nonaktifkan' : 'Aktifkan' }}">
                                                                <i class="fas fa-{{ $api->is_active ? 'pause' : 'play' }}"></i>
                                                            </button>
                                                        </form>
                                                        <form action="{{ route('settings.api.destroy', $api) }}" method="POST" style="display: inline;">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="btn btn-danger btn-action-card" 
                                                                    onclick="return confirm('Hapus API endpoint ini?')" title="Hapus">
                                                                <i class="fas fa-trash"></i>
                                                            </button>
                                                        </form>
                                                    </div>
                                                </td>
                                            </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        @empty
                            <div class="card-body text-center py-5">
                                <i class="fas fa-search fa-3x text-muted mb-3"></i>
                                <h5 class="text-muted">Tidak ada hasil ditemukan</h5>
                                <p class="text-muted">Coba gunakan kata kunci yang berbeda atau <a href="{{ route('settings.api.index') }}" class="text-primary">reset pencarian</a></p>
                            </div>
                        @endforelse

                        {{-- Pagination --}}
                        @if($apiEndpoints->hasPages())
                        <div class="card-body border-top">
                            <div class="d-flex justify-content-between align-items-center">
                                <div class="text-muted">
                                    Menampilkan {{ $apiEndpoints->firstItem() ?? 0 }} sampai {{ $apiEndpoints->lastItem() ?? 0 }} 
                                    dari {{ $apiEndpoints->total() }} APIs
                                </div>
                                <div>
                                    {{ $apiEndpoints->appends(request()->query())->links() }}
                                </div>
                            </div>
                        </div>
                        @endif
                    @else
                        <div class="text-center py-5">
                            <i class="fas fa-code fa-3x text-muted mb-3"></i>
                            <h5 class="text-muted">Belum ada API endpoints</h5>
                            <p class="text-muted">Buat API endpoint pertama atau generate dari tabel dinamis</p>
                            <a href="{{ route('settings.api.create') }}" class="btn btn-primary">
                                <i class="fas fa-plus"></i> Tambah API Endpoint
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Generate APIs Modal -->
<div id="generateModal" class="modal" style="display: none;">
    <div class="modal-content">
        <div class="modal-header">
            <h5 class="modal-title">
                <i class="fas fa-magic"></i> Generate API Endpoints
            </h5>
            <button type="button" class="close" onclick="closeModal('generateModal')">&times;</button>
        </div>
        <form action="{{ route('settings.api.generate') }}" method="POST">
            @csrf
            <div class="modal-body">
                <div class="form-group">
                    <label for="table_id" class="form-label">Pilih Tabel <span class="text-danger">*</span></label>
                    <select name="table_id" id="table_id" class="form-control" required>
                        <option value="">-- Pilih Tabel --</option>
                        @foreach(\App\Models\DynamicTable::where('is_active', true)->get() as $table)
                            <option value="{{ $table->id }}">{{ $table->name }} ({{ $table->table_name }})</option>
                        @endforeach
                    </select>
                    <small class="text-muted">Generate 5 endpoint CRUD (GET, POST, PUT, DELETE) untuk tabel ini</small>
                </div>

                <div class="form-group">
                    <label for="gen_permission_id" class="form-label">Permission (Opsional)</label>
                    <select name="permission_id" id="gen_permission_id" class="form-control">
                        <option value="">-- Tanpa Permission --</option>
                        @foreach(\App\Models\Permission::with(['menu', 'action'])->get() as $permission)
                            <option value="{{ $permission->id }}">
                                {{ $permission->menu->name ?? 'N/A' }}.{{ $permission->action->slug ?? 'N/A' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="use_ip_restriction" value="1" id="gen_use_ip_restriction">
                                <label class="form-check-label" for="gen_use_ip_restriction">
                                    IP Restriction
                                </label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="use_rate_limit" value="1" id="gen_use_rate_limit">
                                <label class="form-check-label" for="gen_use_rate_limit">
                                    Rate Limiting
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="form-group" id="gen_ip_section" style="display: none;">
                        <label for="gen_ip_whitelist" class="form-label">IP Whitelist</label>
                        <input type="text" name="ip_whitelist" id="gen_ip_whitelist" class="form-control" 
                               placeholder="192.168.1.1, 10.0.0.0/8">
                        <small class="text-muted">Pisahkan dengan koma untuk multiple IP</small>
                    </div>

                    <div class="row" id="gen_rate_section" style="display: none;">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="gen_rate_limit_max" class="form-label">Max Requests</label>
                                <input type="number" name="rate_limit_max" id="gen_rate_limit_max" class="form-control" value="60" min="1">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="gen_rate_limit_period" class="form-label">Period (seconds)</label>
                                <input type="number" name="rate_limit_period" id="gen_rate_limit_period" class="form-control" value="60" min="1">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('generateModal')">
                        Batal
                    </button>
                    <button type="submit" class="btn btn-success">
                        <i class="fas fa-magic"></i> Generate APIs
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Function to close modal
function closeModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        modal.style.display = 'none';
        modal.classList.remove('show');
        
        // Restore body scroll
        document.body.style.overflow = '';
    }
}

// Function to open modal
function openModal(modalId) {
    const modal = document.getElementById(modalId);
    if (modal) {
        // Force close any other modals first
        closeAllModals();
        
        // Small delay to ensure clean display
        setTimeout(() => {
            modal.style.display = 'block';
            modal.style.zIndex = '9999';
            modal.style.position = 'fixed';
            modal.style.top = '0';
            modal.style.left = '0';
            modal.style.width = '100%';
            modal.style.height = '100%';
            modal.style.backgroundColor = 'rgba(0, 0, 0, 0.5)';
            
            // Add show class for additional styling
            modal.classList.add('show');
            
            // Ensure body doesn't scroll when modal is open
            document.body.style.overflow = 'hidden';
            
            console.log('Modal opened:', modalId, 'z-index:', modal.style.zIndex);
        }, 10);
    }
}

// Function to close all modals
function closeAllModals() {
    const modals = document.querySelectorAll('.modal');
    modals.forEach(modal => {
        modal.style.display = 'none';
        modal.classList.remove('show');
    });
    document.body.style.overflow = '';
}

// Copy endpoint functionality
function copyEndpoint(element) {
    const endpoint = element.getAttribute('data-endpoint');
    
    // Use modern clipboard API if available
    if (navigator.clipboard) {
        navigator.clipboard.writeText(endpoint).then(function() {
            showCopySuccess(element);
        }).catch(function() {
            fallbackCopy(endpoint, element);
        });
    } else {
        fallbackCopy(endpoint, element);
    }
}

// Fallback copy method for older browsers
function fallbackCopy(text, element) {
    const textArea = document.createElement('textarea');
    textArea.value = text;
    textArea.style.position = 'fixed';
    textArea.style.left = '-9999px';
    document.body.appendChild(textArea);
    textArea.select();
    
    try {
        document.execCommand('copy');
        showCopySuccess(element);
    } catch (err) {
        showCopyError(element);
    }
    
    document.body.removeChild(textArea);
}

// Show success feedback
function showCopySuccess(element) {
    const icon = element.querySelector('i');
    const originalClass = icon.className;
    
    // Change icon to checkmark
    icon.className = 'fas fa-check';
    element.classList.remove('btn-outline-secondary');
    element.classList.add('btn-success');
    
    // Show tooltip
    element.setAttribute('title', 'Copied!');
    
    // Reset after 2 seconds
    setTimeout(() => {
        icon.className = originalClass;
        element.classList.remove('btn-success');
        element.classList.add('btn-outline-secondary');
        element.setAttribute('title', 'Copy Full URL');
    }, 2000);
}

// Show error feedback
function showCopyError(element) {
    const icon = element.querySelector('i');
    const originalClass = icon.className;
    
    // Change icon to X
    icon.className = 'fas fa-times';
    element.classList.remove('btn-outline-secondary');
    element.classList.add('btn-danger');
    element.setAttribute('title', 'Copy failed!');
    
    // Reset after 2 seconds
    setTimeout(() => {
        icon.className = originalClass;
        element.classList.remove('btn-danger');
        element.classList.add('btn-outline-secondary');
        element.setAttribute('title', 'Copy Full URL');
    }, 2000);
}

document.addEventListener('DOMContentLoaded', function() {
    // Initialize copy endpoint buttons
    document.querySelectorAll('.copy-endpoint-btn').forEach(button => {
        button.addEventListener('click', function() {
            copyEndpoint(this);
        });
    });
    
    // Initialize tooltips if Bootstrap is available
    if (typeof bootstrap !== 'undefined' && bootstrap.Tooltip) {
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl);
        });
    }

    // Toggle IP section
    document.getElementById('gen_use_ip_restriction').addEventListener('change', function() {
        document.getElementById('gen_ip_section').style.display = this.checked ? 'block' : 'none';
    });

    // Toggle Rate section
    document.getElementById('gen_use_rate_limit').addEventListener('change', function() {
        document.getElementById('gen_rate_section').style.display = this.checked ? 'block' : 'none';
    });
    
    // Close modal when clicking outside
    window.addEventListener('click', function(event) {
        const generateModal = document.getElementById('generateModal');
        if (event.target === generateModal) {
            generateModal.style.display = 'none';
        }
    });
    
    // Close modal with Escape key
    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape') {
            closeModal('generateModal');
        }
    });
});
</script>

<style>
/* Simple styling for grouped tables */
.table-group {
    margin-bottom: 2rem;
    border: 1px solid #dee2e6;
    border-radius: 0.375rem;
    overflow: hidden;
}

.table-group-header {
    background-color: #f8f9fa;
    padding: 1rem 1.5rem;
    border-bottom: 1px solid #dee2e6;
}

.table-group:last-child {
    margin-bottom: 0;
}

.table-group .table {
    margin-bottom: 0;
}

.table-group .table thead th {
    border-top: none;
    font-weight: 600;
    font-size: 0.875rem;
    color: #495057;
}

.btn-group-sm .btn {
    padding: 0.25rem 0.5rem;
    font-size: 0.75rem;
}

/* Copy button styling */
.copy-endpoint-btn {
    transition: all 0.3s ease;
    min-width: 32px;
}

.copy-endpoint-btn:hover {
    transform: translateY(-1px);
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.copy-endpoint-btn.btn-success {
    animation: successPulse 0.3s ease;
}

.copy-endpoint-btn.btn-danger {
    animation: errorShake 0.3s ease;
}

@keyframes successPulse {
    0% { transform: scale(1); }
    50% { transform: scale(1.1); }
    100% { transform: scale(1); }
}

@keyframes errorShake {
    0%, 100% { transform: translateX(0); }
    25% { transform: translateX(-2px); }
    75% { transform: translateX(2px); }
}

/* Endpoint display improvements */
.table td code {
    font-size: 0.85rem;
    padding: 0.25rem 0.5rem;
    border-radius: 0.25rem;
    word-break: break-all;
}

/* Responsive adjustments */
@media (max-width: 768px) {
    .table-group-header {
        padding: 0.75rem 1rem;
    }
    
    .table-group-header h5 {
        font-size: 1rem;
    }
    
    .btn-group {
        flex-direction: column;
    }
    
    .btn-group .btn {
        border-radius: 0.25rem !important;
        margin-bottom: 0.25rem;
    }
}
</style>

@endsection