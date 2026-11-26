@extends('layouts.app')

@section('content')
    <section class="roles-section">
        <div class="roles-header">
            <div>
                <a href="{{ route('settings.database.import') }}" class="btn btn-sm btn-secondary mb-3">
                    <i class="fas fa-arrow-left"></i> Kembali
                </a>
                <h1 class="page-title">Detail Import Data</h1>
                <p class="text-muted">{{ $import->original_filename }}</p>
            </div>
        </div>

        <!-- Import Status Card -->
        <div class="card mb-4">
            <div class="card-header bg-light">
                <h5 class="card-title mb-0">
                    <i class="fas fa-info-circle me-2"></i>Informasi Import
                </h5>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6">
                        <p><strong>File:</strong> {{ $import->original_filename }}</p>
                        <p><strong>Format:</strong> <span class="badge bg-secondary">{{ strtoupper($import->file_format) }}</span></p>
                        <p><strong>Tabel Target:</strong> {{ $import->dynamicTable?->name ?? '-' }}</p>
                        <p><strong>Status:</strong> 
                            <span class="badge bg-{{ $import->status === 'success' ? 'success' : ($import->status === 'failed' ? 'danger' : 'warning') }}">
                                {{ ucfirst($import->status) }}
                            </span>
                        </p>
                    </div>
                    <div class="col-md-6">
                        <p><strong>Di-import oleh:</strong> {{ $import->importedByUser?->name ?? 'System' }}</p>
                        <p><strong>Waktu:</strong> {{ $import->imported_at?->format('d-m-Y H:i:s') ?? '-' }}</p>
                        <p><strong>Durasi:</strong> {{ $import->duration_seconds ?? '-' }} detik</p>
                        <p><strong>Progress:</strong> {{ $import->progress_percentage }}%</p>
                    </div>
                </div>

                @if($import->error_message)
                    <hr>
                    <div class="alert alert-danger">
                        <strong>Error Message:</strong>
                        <p class="mb-0">{{ $import->error_message }}</p>
                    </div>
                @endif
            </div>
        </div>

        <!-- Import Statistics -->
        <div class="card mb-4">
            <div class="card-header bg-light">
                <h5 class="card-title mb-0">
                    <i class="fas fa-chart-bar me-2"></i>Statistik Import
                </h5>
            </div>
            <div class="card-body">
                <div class="row text-center">
                    <div class="col-md-3">
                        <h3 class="text-primary">{{ $import->total_records ?? 0 }}</h3>
                        <p class="text-muted">Total Records</p>
                    </div>
                    <div class="col-md-3">
                        <h3 class="text-success">{{ $import->imported_records }}</h3>
                        <p class="text-muted">Imported</p>
                    </div>
                    <div class="col-md-3">
                        <h3 class="text-warning">{{ $import->skipped_records }}</h3>
                        <p class="text-muted">Skipped</p>
                    </div>
                    <div class="col-md-3">
                        <h3 class="text-info">{{ $import->success_rate }}%</h3>
                        <p class="text-muted">Success Rate</p>
                    </div>
                </div>

                <!-- Progress Bar -->
                <div class="mt-4">
                    <div class="progress" style="height: 25px;">
                        <div class="progress-bar bg-success" role="progressbar" 
                             style="width: {{ min($import->imported_records / max($import->total_records, 1) * 100, 100) }}%">
                            {{ number_format(min($import->imported_records / max($import->total_records, 1) * 100, 100), 0) }}%
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Column Mapping (if applicable) -->
        @if($import->column_mapping && !empty($import->column_mapping))
            <div class="card mb-4">
                <div class="card-header bg-light">
                    <h5 class="card-title mb-0">
                        <i class="fas fa-columns me-2"></i>Column Mapping
                    </h5>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Source Column</th>
                                    <th>Target Column</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($import->column_mapping as $source => $target)
                                    <tr>
                                        <td><code>{{ $source }}</code></td>
                                        <td><code>{{ $target }}</code></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif

        <!-- Actions -->
        <div class="card">
            <div class="card-body">
                <div class="d-flex gap-2">
                    <a href="{{ route('settings.database.import') }}" class="btn btn-secondary">
                        <i class="fas fa-arrow-left me-2"></i>Kembali ke Import
                    </a>
                    <form action="{{ route('settings.database.import.destroy', $import) }}" method="POST" style="display: inline;">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-danger" onclick="return confirm('Hapus record import ini?')">
                            <i class="fas fa-trash me-2"></i>Hapus Record
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </section>
@endsection
