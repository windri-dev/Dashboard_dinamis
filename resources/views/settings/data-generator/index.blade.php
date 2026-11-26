@extends('layouts.app')

@section('title', 'Data Generator')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="mb-1">
                            <i class="fas fa-magic me-2"></i>Data Generator
                        </h5>
                        <small class="text-muted">Generate dummy data untuk testing</small>
                    </div>
                    <div class="d-flex gap-2 align-items-center">
                        <a href="#" class="btn btn-success btn-sm disabled" id="semiManualBtn" title="Pilih tabel terlebih dahulu untuk menggunakan Semi-Manual Generator">
                            <i class="fas fa-edit me-1"></i><span class="btn-text">Semi-Manual Generator (Pilih Tabel Dulu)</span>
                        </a>
                    </div>
                </div>
                
                <div class="card-body">
                    @if(session('success'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    @if(session('error'))
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <i class="fas fa-exclamation-circle me-2"></i>{{ session('error') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    @endif

                    <!-- Info Card -->
                    <div class="row">
                        <div class="col-md-8">
                            <div class="alert alert-info border-start border-primary border-4" role="alert">
                                <h6 class="alert-heading"><i class="fas fa-info-circle me-2"></i>Data Generator Options</h6>
                                <div class="row">
                                    <div class="col-md-6">
                                        <strong>🤖 Auto Generator (Current Page)</strong>
                                        <p class="mb-0 small">Generate semua kolom otomatis menggunakan pattern yang dipelajari dari data existing</p>
                                    </div>
                                    <div class="col-md-6">
                                        <strong>✏️ Semi-Manual Generator</strong>
                                        <p class="mb-0 small">Isi beberapa kolom secara manual, sisanya auto-generate</p>
                                        <a href="{{ route('settings.semi-manual.create') }}" class="btn btn-outline-primary btn-xs mt-1" id="semiManualInfo">
                                            <i class="fas fa-external-link-alt me-1"></i>Coba Semi-Manual
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <form id="dataGeneratorForm">
                        @csrf
                        <div class="row">
                            <!-- Table Selection -->
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="table_id" class="form-label">
                                        <i class="fas fa-table me-1"></i>Pilih Tabel
                                    </label>
                                    <select class="form-select" id="table_id" name="table_id" required>
                                        <option value="">-- Pilih Tabel --</option>
                                        @foreach($tables as $table)
                                        <option value="{{ $table->id }}" data-table-name="{{ $table->table_name }}">
                                            {{ $table->name }} ({{ $table->table_name }})
                                        </option>
                                        @endforeach
                                    </select>
                                    <div class="form-text">Pilih tabel dinamis yang sudah dibuat</div>
                                </div>
                            </div>

                            <!-- Record Count -->
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="record_count" class="form-label">
                                        <i class="fas fa-list-ol me-1"></i>Jumlah Record
                                    </label>
                                    <input type="number" class="form-control" id="record_count" name="record_count" 
                                           min="1" max="10000" value="50" required>
                                    <div class="form-text">Maksimal 10.000 record per generate</div>
                                </div>
                            </div>
                        </div>

                        <div class="row">
                            <!-- Batch Processing Mode -->
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">
                                        <i class="fas fa-cogs me-1"></i>Batch Processing
                                    </label>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="batch_mode" 
                                               id="batch_auto" value="auto" checked>
                                        <label class="form-check-label" for="batch_auto">
                                            Auto (Sistem akan tentukan batch size optimal)
                                        </label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="batch_mode" 
                                               id="batch_manual" value="manual">
                                        <label class="form-check-label" for="batch_manual">
                                            Manual (Tentukan batch size sendiri)
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <!-- Manual Batch Size -->
                            <div class="col-md-6" id="manual_batch_size" style="display: none;">
                                <div class="mb-3">
                                    <label for="batch_size" class="form-label">
                                        <i class="fas fa-layer-group me-1"></i>Batch Size
                                    </label>
                                    <input type="number" class="form-control" id="batch_size" name="batch_size" 
                                        min="10" max="1000" value="100">
                                    <div class="form-text">10 - 1000 record per batch</div>
                                </div>
                            </div>
                        </div>

                        <!-- Foreign Keys Configuration -->
                        <div id="foreign_keys_section" style="display: none;">
                            <hr>
                            <h6><i class="fas fa-link me-2"></i>Konfigurasi Foreign Keys</h6>
                            <div id="foreign_keys_container">
                                <!-- Foreign keys akan dimuat via AJAX -->
                            </div>
                        </div>

                        <!-- Generate Button -->
                        <div class="d-flex justify-content-between align-items-center mt-4">
                            <div id="generation_info" class="text-muted" style="display: none;">
                                <i class="fas fa-info-circle me-1"></i>
                                <span id="info_text"></span>
                            </div>
                            
                            <button type="submit" class="btn btn-primary" id="generateBtn">
                                <i class="fas fa-magic me-2"></i>Generate Data
                            </button>
                        </div>
                    </form>

                    <!-- Progress Section -->
                    <div id="progress_section" style="display: none;" class="mt-4">
                        <div class="card bg-light">
                            <div class="card-body">
                                <h6><i class="fas fa-spinner fa-spin me-2"></i>Generating Data...</h6>
                                <div class="progress">
                                    <div id="progress_bar" class="progress-bar progress-bar-striped progress-bar-animated" 
                                        role="progressbar" style="width: 0%"></div>
                                </div>
                                <div class="mt-2">
                                    <small id="progress_text" class="text-muted">Preparing...</small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Result Section -->
                    <div id="result_section" style="display: none;" class="mt-4">
                        <div class="card">
                            <div class="card-body">
                                <h6><i class="fas fa-check-circle text-success me-2"></i>Generation Complete!</h6>
                                <p id="result_message" class="mb-0"></p>
                                <div class="mt-3">
                                    <button id="viewTableBtn" class="btn btn-outline-primary btn-sm">
                                        <i class="fas fa-eye me-1"></i>Lihat Tabel
                                    </button>
                                    <button id="generateAgainBtn" class="btn btn-outline-secondary btn-sm">
                                        <i class="fas fa-redo me-1"></i>Generate Lagi
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Info Modal -->
<div class="modal fade" id="infoModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">
                    <i class="fas fa-info-circle me-2"></i>Informasi Data Generator
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <h6>Cara Penggunaan:</h6>
                <ol>
                    <li>Pilih tabel dinamis yang sudah dibuat</li>
                    <li>Tentukan jumlah record yang ingin digenerate</li>
                    <li>Pilih mode batch processing (auto/manual)</li>
                    <li>Konfigurasi foreign keys jika ada</li>
                    <li>Klik "Generate Data"</li>
                </ol>
                
                <h6 class="mt-3">Tipe Data yang Didukung:</h6>
                <ul class="list-unstyled">
                    <li><i class="fas fa-check text-success me-2"></i>String/VARCHAR - Nama, title, alamat</li>
                    <li><i class="fas fa-check text-success me-2"></i>Text/LONGTEXT - Paragraf panjang</li>
                    <li><i class="fas fa-check text-success me-2"></i>Integer/BIGINT - Angka random</li>
                    <li><i class="fas fa-check text-success me-2"></i>Decimal/Float - Angka desimal</li>
                    <li><i class="fas fa-check text-success me-2"></i>Date/DateTime - Tanggal random</li>
                    <li><i class="fas fa-check text-success me-2"></i>Boolean - True/False</li>
                    <li><i class="fas fa-check text-success me-2"></i>Email - Email valid</li>
                    <li><i class="fas fa-check text-success me-2"></i>Phone - Nomor HP Indonesia</li>
                    <li><i class="fas fa-check text-success me-2"></i>URL - Link website</li>
                    <li><i class="fas fa-check text-success me-2"></i>JSON - Object JSON</li>
                    <li><i class="fas fa-check text-success me-2"></i>ENUM - Pilihan dari options</li>
                </ul>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
.foreign-key-item {
    border: 1px solid #dee2e6;
    border-radius: 0.375rem;
    padding: 1rem;
    margin-bottom: 1rem;
    background-color: #f8f9fa;
}

.foreign-key-item h6 {
    color: #495057;
    margin-bottom: 0.75rem;
}

.progress {
    height: 1.5rem;
}

.card-header {
    background-color: #f8f9fa;
    border-bottom: 1px solid #dee2e6;
}

#result_section .card {
    border-color: #198754;
    background-color: #d1e7dd;
}

/* Disabled button styling */
.btn.disabled, .btn:disabled {
    opacity: 0.6;
    cursor: not-allowed;
}

.btn.disabled:hover, .btn:disabled:hover {
    opacity: 0.6;
    transform: none;
}
</style>
@endpush

@push('scripts')
<script>
$(document).ready(function() {
    let currentTableName = '';
    
    // Handle batch mode change
    $('input[name="batch_mode"]').change(function() {
        if ($(this).val() === 'manual') {
            $('#manual_batch_size').show();
        } else {
            $('#manual_batch_size').hide();
        }
    });
    
    // Handle table selection change
    $('#table_id').change(function() {
        const tableId = $(this).val();
        currentTableName = $(this).find('option:selected').data('table-name');
        
        // Update semua semi-manual button URLs dengan table_id yang dipilih
        const semiManualBtns = $('#semiManualBtn, #semiManualInfo');
        if (tableId) {
            semiManualBtns.attr('href', '{{ route("settings.semi-manual.create") }}?table_id=' + tableId);
            semiManualBtns.attr('title', 'Generate data dengan input manual untuk kolom tertentu - Table: ' + currentTableName);
            
            // Enable buttons dan update text
            semiManualBtns.removeClass('disabled').prop('disabled', false);
            $('#semiManualBtn .btn-text').text('Semi-Manual Generator');
            $('#semiManualInfo').html('<i class="fas fa-external-link-alt me-1"></i>Coba Semi-Manual (' + currentTableName + ')');
            
            loadForeignKeys(tableId);
            updateGenerationInfo();
        } else {
            // Disable buttons ketika belum pilih table
            semiManualBtns.addClass('disabled').prop('disabled', true);
            semiManualBtns.attr('href', '#');
            semiManualBtns.attr('title', 'Pilih tabel terlebih dahulu untuk menggunakan Semi-Manual Generator');
            
            $('#semiManualBtn .btn-text').text('Semi-Manual Generator (Pilih Tabel Dulu)');
            $('#semiManualInfo').html('<i class="fas fa-external-link-alt me-1"></i>Coba Semi-Manual (Pilih Tabel Dulu)');
            
            $('#foreign_keys_section').hide();
            $('#generation_info').hide();
        }
    });
    
    // Handle record count change
    $('#record_count').on('input', function() {
        updateGenerationInfo();
    });
    
    // Load foreign keys for selected table
    function loadForeignKeys(tableId) {
        $.get('{{ route("settings.data-generator.foreign-keys") }}', { table_id: tableId })
            .done(function(response) {
                if (response.foreign_keys && response.foreign_keys.length > 0) {
                    renderForeignKeys(response.foreign_keys);
                    $('#foreign_keys_section').show();
                } else {
                    $('#foreign_keys_section').hide();
                }
            })
            .fail(function(xhr) {
                console.error('Error loading foreign keys:', xhr.responseJSON);
                $('#foreign_keys_section').hide();
            });
    }
    
    // Render foreign keys configuration
    function renderForeignKeys(foreignKeys) {
        let html = '';
        
        foreignKeys.forEach(function(fk) {
            html += `
                <div class="foreign-key-item">
                    <h6>${fk.display_name} (${fk.column_name})</h6>
                    <p class="text-muted mb-2">Reference to: ${fk.foreign_table}</p>
                    
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" 
                                       name="foreign_keys[${fk.column_name}][mode]" 
                                       id="fk_auto_${fk.column_name}" value="auto" checked>
                                <label class="form-check-label" for="fk_auto_${fk.column_name}">
                                    Auto (Random dari data existing)
                                </label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" 
                                       name="foreign_keys[${fk.column_name}][mode]" 
                                       id="fk_manual_${fk.column_name}" value="manual">
                                <label class="form-check-label" for="fk_manual_${fk.column_name}">
                                    Manual (Pilih ID spesifik)
                                </label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <select class="form-select" name="foreign_keys[${fk.column_name}][value]" 
                                    id="fk_value_${fk.column_name}" disabled>
                                <option value="">-- Pilih ID --</option>`;
                                
            if (fk.foreign_data && fk.foreign_data.length > 0) {
                fk.foreign_data.forEach(function(data) {
                    html += `<option value="${data.id}">${data.id} - ${data.display_name}</option>`;
                });
            }
            
            html += `
                            </select>
                        </div>
                    </div>
                    
                    ${!fk.has_data ? '<div class="alert alert-warning mt-2 mb-0"><small><i class="fas fa-exclamation-triangle me-1"></i>Tabel ' + fk.foreign_table + ' tidak memiliki data</small></div>' : ''}
                </div>
            `;
        });
        
        $('#foreign_keys_container').html(html);
        
        // Handle FK mode change
        $('input[name*="[mode]"]').change(function() {
            const columnName = $(this).attr('name').match(/\[(.*?)\]/)[1];
            const selectElement = $('#fk_value_' + columnName);
            
            if ($(this).val() === 'manual') {
                selectElement.prop('disabled', false);
            } else {
                selectElement.prop('disabled', true);
                selectElement.val('');
            }
        });
    }
    
    // Update generation info
    function updateGenerationInfo() {
        const recordCount = $('#record_count').val();
        const tableName = currentTableName;
        
        if (recordCount && tableName) {
            $('#info_text').text(`Akan generate ${recordCount} record ke tabel "${tableName}"`);
            $('#generation_info').show();
        } else {
            $('#generation_info').hide();
        }
    }
    
    // Handle form submission
    $('#dataGeneratorForm').submit(function(e) {
        e.preventDefault();
        
        // Show progress
        $('#progress_section').show();
        $('#result_section').hide();
        $('#generateBtn').prop('disabled', true);
        
        // Start progress animation
        let progress = 0;
        const progressInterval = setInterval(function() {
            progress += Math.random() * 15;
            if (progress > 90) progress = 90;
            
            $('#progress_bar').css('width', progress + '%');
            $('#progress_text').text(`Processing... ${Math.round(progress)}%`);
        }, 500);
        
        // Submit form
        $.post('{{ route("settings.data-generator.generate") }}', $(this).serialize())
            .done(function(response) {
                clearInterval(progressInterval);
                $('#progress_bar').css('width', '100%');
                $('#progress_text').text('Complete!');
                
                setTimeout(function() {
                    $('#progress_section').hide();
                    $('#result_section').show();
                    $('#result_message').text(response.message);
                    $('#generateBtn').prop('disabled', false);
                }, 1000);
            })
            .fail(function(xhr) {
                clearInterval(progressInterval);
                $('#progress_section').hide();
                $('#generateBtn').prop('disabled', false);
                
                let errorMessage = 'Terjadi kesalahan saat generate data';
                if (xhr.responseJSON && xhr.responseJSON.error) {
                    errorMessage = xhr.responseJSON.error;
                } else if (xhr.responseJSON && xhr.responseJSON.errors) {
                    const errors = Object.values(xhr.responseJSON.errors).flat();
                    errorMessage = errors.join(', ');
                }
                
                alert('Error: ' + errorMessage);
            });
    });
    
    // Handle view table button
    $('#viewTableBtn').click(function() {
        if (currentTableName) {
            window.open(`{{ url('/dashboard/table') }}/${currentTableName}`, '_blank');
        }
    });
    
    // Handle generate again button
    $('#generateAgainBtn').click(function() {
        $('#result_section').hide();
        $('#dataGeneratorForm')[0].reset();
        $('#foreign_keys_section').hide();
        $('#generation_info').hide();
        currentTableName = '';
    });
});
</script>
@endpush