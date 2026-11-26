@extends('layouts.app')

@section('title', 'Semi-Manual Data Generator - Pilih Tabel')

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-header">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-edit me-2"></i>Semi-Manual Data Generator
                        </h5>
                        <a href="{{ route('settings.data-generator.index') }}" class="btn btn-secondary btn-sm">
                            <i class="fas fa-arrow-left me-1"></i>Kembali ke Data Generator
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

                    <div class="alert alert-info border-start border-primary border-4" role="alert">
                        <h6 class="alert-heading"><i class="fas fa-info-circle me-2"></i>Pilih Tabel untuk Semi-Manual Generator</h6>
                        <p class="mb-0">Silakan pilih tabel dinamis yang ingin Anda gunakan untuk generate data secara semi-manual. Anda dapat mengisi beberapa kolom secara manual dan sisanya akan digenerate otomatis.</p>
                        
                        <!-- Debug/Test Links -->
                        {{-- <div class="mt-2 small">
                            <strong>Quick Access:</strong>
                            <a href="{{ route('settings.semi-manual.create') }}?table_id=1" class="btn btn-sm btn-outline-primary ms-1">Data Ditail (ID:1)</a>
                            <a href="{{ route('settings.semi-manual.create') }}?table_id=7" class="btn btn-sm btn-outline-success ms-1">Data Domains (ID:7)</a>
                            <a href="{{ route('settings.semi-manual.create') }}?table_id=3" class="btn btn-sm btn-outline-info ms-1">Test Employees (ID:3)</a>
                        </div> --}}
                        
                    </div>

                    @if($tables->count() > 0)
                        <div class="row">
                            @foreach($tables as $table)
                            <div class="col-md-6 col-lg-4 mb-3">
                                <div class="card h-100 border-2 table-select-card" style="cursor: pointer;">
                                    <div class="card-body text-center">
                                        <div class="mb-3">
                                            <i class="fas fa-table fa-3x text-primary"></i>
                                        </div>
                                        <h6 class="card-title">{{ $table->name }}</h6>
                                        <p class="card-text text-muted small">{{ $table->table_name }}</p>
                                        <a href="{{ route('settings.semi-manual.create') }}?table_id={{ $table->id }}" 
                                        class="btn btn-primary btn-sm select-table-btn">
                                            <i class="fas fa-arrow-right me-1"></i>Pilih Tabel
                                        </a>
                                    </div>
                                </div>
                            </div>
                            @endforeach
                        </div>
                    @else
                        <div class="alert alert-warning" role="alert">
                            <i class="fas fa-exclamation-triangle me-2"></i>
                            Belum ada tabel dinamis yang tersedia. 
                            <a href="{{ route('settings.tables.index') }}" class="alert-link">Buat tabel dinamis terlebih dahulu</a>.
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
.table-select-card {
    transition: all 0.3s ease;
    border: 2px solid #dee2e6;
}

.table-select-card:hover {
    transform: translateY(-5px);
    border-color: #007bff !important;
    transition: all 0.3s ease;
}

.table-select-card:active {
    transform: translateY(-2px);
}

/* Make sure buttons are clickable */
.select-table-btn {
    position: relative;
    z-index: 10;
    text-decoration: none !important;
}

.select-table-btn:hover {
    background-color: #0056b3 !important;
    border-color: #0056b3 !important;
    text-decoration: none !important;
}

/* Card body styling */
.card-body {
    position: relative;
}

/* Ensure the whole card is interactive */
.table-select-card {
    cursor: pointer;
}

.table-select-card .card-body:hover {
    background-color: #f8f9fa;
}
</style>
@endpush

@push('scripts')
<script>
$(document).ready(function() {
    console.log('Semi-manual table selector loaded - Simple version');
    
    // Add hover effect for cards
    $('.table-select-card').hover(
        function() {
            $(this).addClass('shadow-lg');
        },
        function() {
            $(this).removeClass('shadow-lg');
        }
    );
    
    // Add click handler for entire card (optional)
    $('.table-select-card').on('click', function(e) {
        // If clicked target is the button, let it handle naturally
        if ($(e.target).is('a') || $(e.target).closest('a').length) {
            return true;
        }
        
        // Otherwise, trigger the button click
        $(this).find('.select-table-btn')[0].click();
    });
    
    console.log('Event handlers attached - Found ' + $('.select-table-btn').length + ' buttons');
});
</script>
@endpush