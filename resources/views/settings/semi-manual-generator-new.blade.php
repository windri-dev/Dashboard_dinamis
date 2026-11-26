@extends('layouts.app')

@section('title', 'Semi-Manual Data Generator - Pattern Learning')

@php
function getFieldPlaceholder($name, $type) {
    $name = strtolower($name);
    
    if (strpos($name, 'nama') !== false || strpos($name, 'name') !== false) return 'Contoh: Ahmad Budi Santoso';
    if (strpos($name, 'email') !== false) return 'Contoh: ahmad.budi@gmail.com';
    if (strpos($name, 'phone') !== false || strpos($name, 'telp') !== false || strpos($name, 'hp') !== false) return 'Contoh: 081234567890';
    if (strpos($name, 'domain') !== false) return 'Contoh: example.com';
    if (strpos($name, 'website') !== false || strpos($name, 'url') !== false) return 'Contoh: https://www.example.com';
    if (strpos($name, 'alamat') !== false || strpos($name, 'address') !== false) return 'Contoh: Jl. Sudirman No. 123, Jakarta';
    if (strpos($name, 'umur') !== false || strpos($name, 'age') !== false) return 'Contoh: 25';
    if (strpos($name, 'harga') !== false || strpos($name, 'price') !== false || strpos($name, 'gaji') !== false) return 'Contoh: 5000000';
    if (strpos($name, 'label') !== false) return 'Contoh: Kategori Utama';
    
    return 'Masukkan ' . ucwords(str_replace('_', ' ', $name));
}

function getFieldHint($name, $type) {
    $name = strtolower($name);
    
    if (strpos($name, 'email') !== false) return 'AI akan generate email dengan format dan domain serupa';
    if (strpos($name, 'nama') !== false || strpos($name, 'name') !== false) return 'AI akan generate nama dengan pola serupa';
    if (strpos($name, 'phone') !== false) return 'AI akan generate nomor HP dengan format Indonesia serupa';
    if (strpos($name, 'domain') !== false || strpos($name, 'website') !== false) return 'AI akan generate domain/URL dengan pola serupa';
    
    return 'AI akan mempelajari pattern dan generate data serupa';
}
@endphp

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm">
                <div class="card-header bg-gradient-primary text-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">
                            <i class="fas fa-magic me-2"></i>
                            Semi-Manual Generator - {{ $table->name }}
                        </h5>
                        <div>
                            <a href="{{ route('settings.semi-manual.create') }}" class="btn btn-light btn-sm me-2">
                                <i class="fas fa-table me-1"></i>Pilih Tabel Lain
                            </a>
                            <a href="{{ route('settings.data-generator.index') }}" class="btn btn-outline-light btn-sm">
                                <i class="fas fa-arrow-left me-1"></i>Data Generator
                            </a>
                        </div>
                    </div>
                </div>
                
                <div class="card-body">
                    <!-- Info Section -->
                    <div class="alert alert-info border-left-primary">
                        <div class="row align-items-center">
                            <div class="col-md-1 text-center">
                                <i class="fas fa-lightbulb fa-2x text-primary"></i>
                            </div>
                            <div class="col-md-11">
                                <h6><strong>Konsep Pattern Learning:</strong></h6>
                                <ol class="mb-1 small">
                                    <li><strong>Isi form contoh:</strong> Masukkan satu baris data sebagai template/pattern</li>
                                    <li><strong>System belajar:</strong> AI menganalisa pola dari input Anda</li>
                                    <li><strong>Generate otomatis:</strong> System membuat data serupa berdasarkan pattern yang dipelajari</li>
                                </ol>
                                <p class="mb-0 small text-muted">
                                    <i class="fas fa-info-circle me-1"></i>
                                    Contoh: Input "Ahmad Budi" → System generate nama Indonesia lainnya. Input "ahmad@gmail.com" → System generate email dengan format serupa.
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Form Section -->
                    <form id="patternGeneratorForm">
                        @csrf
                        <input type="hidden" name="table_id" value="{{ $table->id }}">
                        
                        <div class="row">
                            <!-- Sample Input Form -->
                            <div class="col-md-8">
                                <div class="card border-primary">
                                    <div class="card-header bg-primary text-white">
                                        <h6 class="mb-0">
                                            <i class="fas fa-edit me-2"></i>Input Sample Data (Template Pattern)
                                        </h6>
                                    </div>
                                    <div class="card-body">
                                        <div class="row" id="sampleInputFields">
                                            @foreach($userColumns as $column)
                                            <div class="col-md-6 mb-3">
                                                <label for="sample_{{ $column['name'] }}" class="form-label">
                                                    <strong>{{ ucwords(str_replace('_', ' ', $column['name'])) }}</strong>
                                                    <small class="text-muted">({{ $column['mysql_type'] }})</small>
                                                </label>
                                                
                                                @if($column['type'] === 'textarea')
                                                    <textarea class="form-control" name="sample_data[{{ $column['name'] }}]" 
                                                              id="sample_{{ $column['name'] }}" 
                                                              placeholder="Contoh: Deskripsi lengkap produk..." 
                                                              rows="3" required></textarea>
                                                @elseif($column['type'] === 'select')
                                                    <select class="form-control" name="sample_data[{{ $column['name'] }}]" 
                                                            id="sample_{{ $column['name'] }}" required>
                                                        <option value="">-- Pilih Opsi --</option>
                                                        <option value="aktif">Aktif</option>
                                                        <option value="tidak aktif">Tidak Aktif</option>
                                                    </select>
                                                @elseif($column['type'] === 'checkbox')
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="checkbox" 
                                                               name="sample_data[{{ $column['name'] }}]" 
                                                               id="sample_{{ $column['name'] }}" value="1">
                                                        <label class="form-check-label" for="sample_{{ $column['name'] }}">
                                                            Ya / Aktif
                                                        </label>
                                                    </div>
                                                @else
                                                    <input type="{{ $column['type'] }}" class="form-control" 
                                                           name="sample_data[{{ $column['name'] }}]" 
                                                           id="sample_{{ $column['name'] }}"
                                                           placeholder="{{ getFieldPlaceholder($column['name'], $column['type']) }}"
                                                           required>
                                                @endif
                                                
                                                <div class="form-text">
                                                    <small>{{ getFieldHint($column['name'], $column['type']) }}</small>
                                                </div>
                                            </div>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Generation Settings -->
                            <div class="col-md-4">
                                <div class="card border-success">
                                    <div class="card-header bg-success text-white">
                                        <h6 class="mb-0">
                                            <i class="fas fa-cogs me-2"></i>Pengaturan Generate
                                        </h6>
                                    </div>
                                    <div class="card-body">
                                        <div class="mb-3">
                                            <label for="record_count" class="form-label">
                                                <strong>Jumlah Data yang Akan Digenerate</strong>
                                            </label>
                                            <input type="number" class="form-control" id="record_count" 
                                                   name="record_count" value="10" min="2" max="1000" required>
                                            <div class="form-text">
                                                <small>Termasuk sample data yang Anda input (minimum 2)</small>
                                            </div>
                                        </div>
                                        
                                        <div class="d-grid gap-2">
                                            <button type="button" class="btn btn-info" id="previewBtn">
                                                <i class="fas fa-eye me-1"></i>Preview Pattern
                                            </button>
                                            <button type="submit" class="btn btn-success" id="generateBtn">
                                                <i class="fas fa-magic me-1"></i>Generate Data
                                            </button>
                                        </div>
                                        
                                        <!-- Progress Section -->
                                        <div id="progressSection" class="mt-3" style="display: none;">
                                            <div class="alert alert-info mb-2">
                                                <i class="fas fa-brain me-1"></i>
                                                <small>AI sedang mempelajari pattern...</small>
                                            </div>
                                            <div class="progress">
                                                <div class="progress-bar progress-bar-striped progress-bar-animated bg-info" 
                                                     role="progressbar" style="width: 0%"></div>
                                            </div>
                                            <small class="text-muted mt-1 d-block" id="progressText">Memulai...</small>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Table Info -->
                                <div class="card border-secondary mt-3">
                                    <div class="card-header bg-secondary text-white">
                                        <h6 class="mb-0">
                                            <i class="fas fa-database me-2"></i>Info Tabel
                                        </h6>
                                    </div>
                                    <div class="card-body">
                                        <p class="mb-1"><strong>Nama:</strong> {{ $table->name }}</p>
                                        <p class="mb-1"><strong>Database:</strong> {{ $table->table_name }}</p>
                                        <p class="mb-0"><strong>Kolom:</strong> {{ count($userColumns) }} fields</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>

                    <!-- Preview Section -->
                    <div id="previewSection" class="mt-4" style="display: none;">
                        <div class="card border-warning">
                            <div class="card-header bg-warning text-dark">
                                <h6 class="mb-0">
                                    <i class="fas fa-search me-2"></i>Preview Pattern Analysis
                                </h6>
                            </div>
                            <div class="card-body">
                                <div id="previewContent">
                                    <!-- Preview akan diisi via JavaScript -->
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Result Section -->
                    <div id="resultSection" class="mt-4" style="display: none;">
                        <div class="card border-success">
                            <div class="card-header bg-success text-white">
                                <h6 class="mb-0">
                                    <i class="fas fa-check-circle me-2"></i>Hasil Generate Data
                                </h6>
                            </div>
                            <div class="card-body">
                                <div id="resultContent">
                                    <!-- Result akan diisi via JavaScript -->
                                </div>
                                <div class="mt-3">
                                    <a id="viewTableBtn" class="btn btn-primary" target="_blank" style="display: none;">
                                        <i class="fas fa-table me-1"></i>Lihat Tabel
                                    </a>
                                    <button type="button" class="btn btn-secondary" id="generateAgainBtn" style="display: none;">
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
@endsection

@push('styles')
<style>
.border-left-primary {
    border-left: 0.25rem solid #4e73df !important;
}

.progress-bar-striped {
    background-image: linear-gradient(45deg,rgba(255,255,255,.15) 25%,transparent 25%,transparent 50%,rgba(255,255,255,.15) 50%,rgba(255,255,255,.15) 75%,transparent 75%,transparent);
    background-size: 1rem 1rem;
}

.form-control:focus {
    border-color: #4e73df;
    box-shadow: 0 0 0 0.2rem rgba(78, 115, 223, 0.25);
}

.card {
    box-shadow: 0 0.15rem 1.75rem 0 rgba(58, 59, 69, 0.15);
    border: 1px solid #e3e6f0;
}

.bg-gradient-primary {
    background: linear-gradient(180deg, #4e73df 10%, #224abe 100%);
}

#previewSection .table-responsive {
    max-height: 400px;
    overflow-y: auto;
}
</style>
@endpush

@push('scripts')
<script>
console.log('=== SEMI-MANUAL SCRIPT LOADING ===');

// Check if jQuery is available
if (typeof $ === 'undefined') {
    console.error('jQuery is not loaded!');
    alert('Error: jQuery tidak ditemukan. Halaman mungkin tidak load dengan benar.');
} else {
    console.log('jQuery version:', $.fn.jquery);
}

$(document).ready(function() {
    console.log('=== DOCUMENT READY - SEMI-MANUAL FORM ===');
    
    const form = $('#patternGeneratorForm');
    const previewBtn = $('#previewBtn');
    const generateBtn = $('#generateBtn');
    const previewSection = $('#previewSection');
    const resultSection = $('#resultSection');
    const progressSection = $('#progressSection');
    
    console.log('Form elements check:', {
        form: form.length,
        previewBtn: previewBtn.length,
        generateBtn: generateBtn.length,
        previewSection: previewSection.length,
        resultSection: resultSection.length,
        progressSection: progressSection.length,
        csrfToken: $('input[name="_token"]').length
    });
    
    if (form.length === 0) {
        console.error('FORM NOT FOUND! Check form ID.');
        alert('Error: Form tidak ditemukan. ID form mungkin salah.');
        return;
    }
    
    if (previewBtn.length === 0) {
        console.error('PREVIEW BUTTON NOT FOUND! Check button ID.');
        alert('Error: Tombol Preview tidak ditemukan. ID button mungkin salah.');
        return;
    }
    
    // Test button click detection
    previewBtn.on('click', function() {
        console.log('=== PREVIEW BUTTON CLICKED SUCCESSFULLY ===');
        alert('Tombol Preview diklik! Check console untuk detail.');
    });
    
    // Alternative event binding test
    $(document).on('click', '#previewBtn', function() {
        console.log('=== PREVIEW BUTTON CLICKED VIA DELEGATION ===');
    });
    
    console.log('Event handlers attached successfully');
    
    // Debug console for testing
    window.debugSemiManual = {
        form: form,
        previewBtn: previewBtn,
        generateBtn: generateBtn,
        testClick: function() {
            console.log('Manual test click...');
            previewBtn.trigger('click');
        },
        testPreview: function() {
            console.log('Testing preview...');
            previewBtn.click();
        }
    };
    
    console.log('Debug object created: window.debugSemiManual');
    console.log('Test manual click dengan: window.debugSemiManual.testClick()');
    
    // ACTUAL PREVIEW FUNCTIONALITY
    previewBtn.off('click').on('click', function() {
        console.log('=== PREVIEW BUTTON CLICKED ===');
        alert('Preview button diklik! Console log untuk detail.');
        
        // Validate form before preview
        const sampleInputs = $('input[name^="sample_data"], textarea[name^="sample_data"], select[name^="sample_data"]');
        let hasData = false;
        
        sampleInputs.each(function() {
            const value = $(this).val();
            if (value && value.trim() !== '') {
                hasData = true;
                return false;
            }
        });
        
        if (!hasData) {
            alert('Harap isi minimal 1 field sample data untuk preview pattern');
            return;
        }
        
        previewBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin me-1"></i>Analyzing...');
        
        const formData = new FormData(form[0]);
        
        fetch('{{ route("settings.semi-manual.preview") }}', {
            method: 'POST',
            body: formData,
            headers: {
                'X-CSRF-TOKEN': $('input[name="_token"]').val()
            }
        })
        .then(response => response.json())
        .then(data => {
            console.log('Preview response:', data);
            if (data.success) {
                alert('Preview berhasil! Check console untuk detail.');
            } else {
                alert('Preview error: ' + (data.message || data.error));
            }
        })
        .catch(error => {
            console.error('Preview error:', error);
            alert('Network error: ' + error.message);
        })
        .finally(() => {
            previewBtn.prop('disabled', false).html('<i class="fas fa-eye me-1"></i>Preview Pattern');
        });
    });
    
    console.log('Preview event handler attached');
});
</script>
@endpush