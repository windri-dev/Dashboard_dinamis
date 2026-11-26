@extends('layouts.app')

@section('title', 'Semi-Manual Data Generator')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white">
                    <h5 class="mb-0">
                        <i class="fas fa-edit me-2"></i>
                        Semi-Manual Data Generator - {{ $table->name }}
                    </h5>
                </div>
                
                <div class="card-body">
                    <!-- Info Section -->
                    <div class="alert alert-info">
                        <h6><i class="fas fa-info-circle me-2"></i>Cara Penggunaan:</h6>
                        <ul class="mb-0">
                            <li>Pilih kolom yang ingin diisi secara manual</li>
                            <li>Kolom lainnya akan diisi otomatis menggunakan pattern yang dipelajari dari data existing</li>
                            <li>Preview data sebelum menyimpan</li>
                        </ul>
                    </div>
                    
                    <!-- Manual Data Form -->
                    <form id="semiManualForm">
                        @csrf
                        <input type="hidden" name="table_id" value="{{ $table->id }}">
                        
                        <div class="row">
                            <!-- Manual Columns Section -->
                            <div class="col-md-6">
                                <h6><i class="fas fa-user-edit me-2"></i>Manual Input</h6>
                                <div class="border rounded p-3 mb-3">
                                    <div id="manualFields">
                                        <!-- Dynamic manual fields will be added here -->
                                    </div>
                                    
                                    <div class="mb-3">
                                        <label class="form-label">Pilih Kolom untuk Input Manual:</label>
                                        <select class="form-select" id="columnSelector">
                                            <option value="">-- Pilih Kolom --</option>
                                            @foreach($table->activeColumns as $column)
                                                <option value="{{ $column->column_name }}">
                                                    {{ $column->name }} ({{ $column->type }})
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Auto-Generated Columns Info -->
                            <div class="col-md-6">
                                <h6><i class="fas fa-robot me-2"></i>Auto-Generated Columns</h6>
                                <div class="border rounded p-3 mb-3">
                                    <div class="small text-muted mb-2">Kolom ini akan diisi otomatis:</div>
                                    <div id="autoColumns">
                                        @foreach($table->activeColumns as $column)
                                            <span class="badge bg-secondary me-1 mb-1" data-column="{{ $column->column_name }}">
                                                {{ $column->name }}
                                            </span>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Generation Settings -->
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="record_count" class="form-label">
                                        <i class="fas fa-list-ol me-1"></i>Jumlah Record
                                    </label>
                                    <input type="number" class="form-control" id="record_count" name="record_count" 
                                           value="10" min="1" max="10000" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="batch_size" class="form-label">
                                        <i class="fas fa-layer-group me-1"></i>Batch Size (Optional)
                                    </label>
                                    <input type="number" class="form-control" id="batch_size" name="batch_size" 
                                           placeholder="Auto" min="1" max="1000">
                                    <div class="form-text">Kosongkan untuk mode auto</div>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Action Buttons -->
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-outline-primary" id="previewBtn">
                                <i class="fas fa-eye me-1"></i>Preview
                            </button>
                            <button type="submit" class="btn btn-success" id="generateBtn">
                                <i class="fas fa-play me-1"></i>Generate & Save
                            </button>
                            <a href="{{ url()->previous() }}" class="btn btn-secondary">
                                <i class="fas fa-arrow-left me-1"></i>Kembali
                            </a>
                        </div>
                    </form>
                </div>
            </div>
            
            <!-- Preview Section -->
            <div class="card shadow-sm mt-4" id="previewCard" style="display: none;">
                <div class="card-header bg-info text-white">
                    <h6 class="mb-0">
                        <i class="fas fa-eye me-2"></i>Preview Data
                    </h6>
                </div>
                <div class="card-body">
                    <div id="previewContent">
                        <!-- Preview content will be loaded here -->
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Success Modal -->
<div class="modal fade" id="successModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title">
                    <i class="fas fa-check-circle me-2"></i>Success
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="successMessage"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-success" data-bs-dismiss="modal">OK</button>
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
    const columnSelector = document.getElementById('columnSelector');
    const manualFields = document.getElementById('manualFields');
    const autoColumns = document.getElementById('autoColumns');
    const previewBtn = document.getElementById('previewBtn');
    const generateBtn = document.getElementById('generateBtn');
    const form = document.getElementById('semiManualForm');
    
    let manualColumns = [];
    
    // Add manual column
    columnSelector.addEventListener('change', function() {
        const columnName = this.value;
        if (!columnName || manualColumns.includes(columnName)) return;
        
        addManualField(columnName);
        updateAutoColumns();
        this.value = '';
    });
    
    function addManualField(columnName) {
        manualColumns.push(columnName);
        
        const fieldDiv = document.createElement('div');
        fieldDiv.className = 'mb-3';
        fieldDiv.dataset.column = columnName;
        
        fieldDiv.innerHTML = `
            <label class="form-label">
                ${columnName}
                <button type="button" class="btn btn-sm btn-outline-danger ms-2" onclick="removeManualField('${columnName}')">
                    <i class="fas fa-times"></i>
                </button>
            </label>
            <input type="text" class="form-control" name="manual_data[${columnName}]" required>
        `;
        
        manualFields.appendChild(fieldDiv);
    }
    
    window.removeManualField = function(columnName) {
        const fieldDiv = document.querySelector(`[data-column="${columnName}"]`);
        if (fieldDiv) {
            fieldDiv.remove();
            manualColumns = manualColumns.filter(col => col !== columnName);
            updateAutoColumns();
        }
    };
    
    function updateAutoColumns() {
        const badges = autoColumns.querySelectorAll('.badge');
        badges.forEach(badge => {
            const column = badge.dataset.column;
            if (manualColumns.includes(column)) {
                badge.className = 'badge bg-warning text-dark me-1 mb-1';
                badge.innerHTML = badge.textContent + ' (Manual)';
            } else {
                badge.className = 'badge bg-secondary me-1 mb-1';
                badge.innerHTML = badge.textContent.replace(' (Manual)', '');
            }
        });
    }
    
    // Preview functionality
    previewBtn.addEventListener('click', function() {
        if (manualColumns.length === 0) {
            alert('Pilih minimal satu kolom untuk input manual');
            return;
        }
        
        previewData();
    });
    
    // Form submission
    form.addEventListener('submit', function(e) {
        e.preventDefault();
        
        if (manualColumns.length === 0) {
            alert('Pilih minimal satu kolom untuk input manual');
            return;
        }
        
        generateData();
    });
    
    function previewData() {
        const formData = new FormData(form);
        
        fetch('{{ route("settings.semi-manual.preview") }}', {
            method: 'POST',
            body: formData,
            headers: {
                'X-CSRF-TOKEN': document.querySelector('input[name="_token"]').value
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                showPreview(data.preview_data, data.manual_columns);
                Toast.info('Preview data berhasil dimuat');
            } else {
                Toast.error('Gagal memuat preview: ' + (data.error || 'Terjadi kesalahan'));
            }
        })
        .catch(error => {
            console.error('Error:', error);
            Toast.error('Gagal terhubung ke server');
        });
    }
    
    function generateData() {
        const formData = new FormData(form);
        
        generateBtn.disabled = true;
        generateBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Generating...';
        
        fetch('{{ route("settings.semi-manual.store") }}', {
            method: 'POST',
            body: formData,
            headers: {
                'X-CSRF-TOKEN': document.querySelector('input[name="_token"]').value
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                Toast.success(data.message || 'Data berhasil di-generate!');
                document.getElementById('successMessage').innerHTML = `
                    <p><strong>${data.message}</strong></p>
                    <ul>
                        <li>Generated Records: ${data.generated_count}</li>
                        <li>Manual Columns: ${data.manual_columns.join(', ')}</li>
                    </ul>
                `;
                new bootstrap.Modal(document.getElementById('successModal')).show();
            } else {
                Toast.error('Gagal generate data: ' + (data.error || 'Terjadi kesalahan'));
            }
        })
        .catch(error => {
            console.error('Error:', error);
            Toast.error('Gagal terhubung ke server');
        })
        .finally(() => {
            generateBtn.disabled = false;
            generateBtn.innerHTML = '<i class="fas fa-play me-1"></i>Generate & Save';
        });
    }
    
    function showPreview(previewData, manualColumns) {
        const previewCard = document.getElementById('previewCard');
        const previewContent = document.getElementById('previewContent');
        
        if (previewData.length === 0) {
            previewContent.innerHTML = '<div class="alert alert-warning">No preview data generated</div>';
        } else {
            let html = '<div class="table-responsive"><table class="table table-sm table-bordered">';
            
            // Header
            html += '<thead class="table-dark"><tr>';
            Object.keys(previewData[0]).forEach(column => {
                const isManual = manualColumns.includes(column);
                html += `<th class="${isManual ? 'bg-warning text-dark' : ''}">${column} ${isManual ? '(Manual)' : '(Auto)'}</th>`;
            });
            html += '</tr></thead>';
            
            // Rows
            html += '<tbody>';
            previewData.forEach(row => {
                html += '<tr>';
                Object.entries(row).forEach(([column, value]) => {
                    const isManual = manualColumns.includes(column);
                    html += `<td class="${isManual ? 'bg-warning bg-opacity-25' : ''}">${value}</td>`;
                });
                html += '</tr>';
            });
            html += '</tbody></table></div>';
            
            previewContent.innerHTML = html;
        }
        
        previewCard.style.display = 'block';
        previewCard.scrollIntoView({ behavior: 'smooth' });
    }
});
</script>
@endpush