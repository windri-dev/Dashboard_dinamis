@extends('layouts.app')

@section('content')
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        @if(session('success'))
            Toast.success("{{ session('success') }}");
        @endif
        @if(session('error'))
            Toast.error("{{ session('error') }}");
        @endif
    });
</script>

    <section class="roles-section">
        <div class="roles-header">
            <div>
                <a href="{{ route('settings.backups.index') }}" class="btn btn-sm btn-secondary mb-3">
                    <i class="fas fa-arrow-left"></i> Kembali
                </a>
                <h1 class="page-title">Import Data</h1>
                <p class="text-muted">Import data dari file SQL, CSV, JSON, atau Excel ke database Anda.</p>
            </div>
        </div>

        <!-- Import Form -->
        <div class="card mb-4">
            <div class="card-header bg-light">
                <h5 class="card-title mb-0">
                    <i class="fas fa-file-import me-2"></i>Upload File
                </h5>
            </div>
            <div class="card-body">
                <form action="{{ route('settings.database.import.store') }}" method="POST" enctype="multipart/form-data" id="importForm">
                    @csrf

                    <!-- File Upload Area -->
                    <div class="mb-4">
                        <label class="form-label">
                            <i class="fas fa-file me-2"></i>Pilih File
                        </label>
                        <div class="file-upload-area" id="fileUploadArea">
                            <div class="text-center py-5">
                                <i class="fas fa-cloud-upload-alt fa-3x mb-3 text-muted"></i>
                                <p>Drag & drop file di sini atau klik untuk memilih</p>
                                <p class="text-muted small">Format: {{ implode(', ', $supportedFormats) }} (Max: 10MB)</p>
                                <input type="file" name="file" id="fileInput" accept=".sql,.csv,.json,.xlsx" class="form-control" style="display: none;">
                            </div>
                        </div>
                        @error('file')
                            <div class="alert alert-danger mt-2">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- File Info Display -->
                    <div id="fileInfo" style="display: none;" class="mb-4">
                        <div class="alert alert-info">
                            <p class="mb-0"><strong>File:</strong> <span id="fileName"></span></p>
                            <p class="mb-0"><strong>Format:</strong> <span id="fileFormat" class="badge bg-secondary"></span></p>
                        </div>
                    </div>

                    <!-- Target Table (for CSV/JSON/Excel) -->
                    <div class="mb-4" id="tableSelectionGroup" style="display: none;">
                        <label for="target_table" class="form-label">
                            <i class="fas fa-table me-2"></i>Target Tabel
                        </label>
                        <select name="target_table" id="target_table" class="form-select @error('target_table') is-invalid @enderror">
                            <option value="">-- Pilih Tabel --</option>
                            @foreach($tables as $table)
                                <option value="{{ $table->id }}" {{ old('target_table') == $table->id ? 'selected' : '' }}>
                                    {{ $table->name }} ({{ $table->table_name }})
                                </option>
                            @endforeach
                        </select>
                        @error('target_table')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- CSV Options -->
                    <div id="csvOptions" style="display: none;" class="mb-4">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="has_header" id="hasHeader" checked>
                            <label class="form-check-label" for="hasHeader">
                                File CSV memiliki header (baris pertama)
                            </label>
                        </div>
                    </div>

                    <!-- Excel Options -->
                    <div id="excelOptions" style="display: none;" class="mb-4">
                        <div class="form-group mb-2">
                            <label for="sheet_index" class="form-label">Sheet Index</label>
                            <input type="number" name="sheet_index" id="sheet_index" class="form-control" value="0" min="0">
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="has_header" id="hasHeaderExcel" checked>
                            <label class="form-check-label" for="hasHeaderExcel">
                                File Excel memiliki header (baris pertama)
                            </label>
                        </div>
                    </div>

                    <!-- Preview Button -->
                    <div id="previewGroup" style="display: none;" class="mb-4">
                        <button type="button" class="btn btn-info" id="previewBtn" onclick="previewData()">
                            <i class="fas fa-eye me-2"></i>Preview Data
                        </button>
                    </div>

                    <!-- Submit Button -->
                    <div class="form-group">
                        <button type="submit" class="btn btn-success" id="submitBtn" disabled>
                            <i class="fas fa-upload me-2"></i>Mulai Import
                        </button>
                        <a href="{{ route('settings.backups.index') }}" class="btn btn-secondary">
                            <i class="fas fa-times me-2"></i>Batal
                        </a>
                    </div>
                </form>
            </div>
        </div>

        <!-- Preview Modal -->
        <div class="modal fade" id="previewModal" tabindex="-1">
            <div class="modal-dialog modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Preview Data</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body" id="previewContent">
                        <div class="text-center">
                            <div class="spinner-border" role="status"></div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                        <button type="button" class="btn btn-primary" onclick="submitImport()">
                            <i class="fas fa-upload me-2"></i>Import Sekarang
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Import History -->
        <div class="card mt-4">
            <div class="card-header bg-light">
                <h5 class="card-title mb-0">
                    <i class="fas fa-history me-2"></i>Riwayat Import
                </h5>
            </div>
            <div class="card-body">
                @if($importHistory->count() > 0)
                    <div class="table-container">
                        <div class="table-wrapper">
                            <table class="table table-sm">
                                <thead>
                                    <tr>
                                        <th>File</th>
                                        <th>Format</th>
                                        <th>Tabel Target</th>
                                        <th>Status</th>
                                        <th>Records</th>
                                        <th>Durasi</th>
                                        <th>Waktu</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($importHistory as $import)
                                        <tr>
                                            <td>
                                                <small>{{ $import->original_filename }}</small>
                                            </td>
                                            <td>
                                                <span class="badge bg-secondary">{{ strtoupper($import->file_format) }}</span>
                                            </td>
                                            <td>{{ $import->dynamicTable?->name ?? '-' }}</td>
                                            <td>
                                                <span class="badge bg-{{ $import->status === 'success' ? 'success' : 'danger' }}">
                                                    {{ ucfirst($import->status) }}
                                                </span>
                                            </td>
                                            <td>{{ $import->imported_records }} / {{ $import->total_records }}</td>
                                            <td>{{ $import->duration_seconds ?? '-' }}s</td>
                                            <td><small>{{ $import->imported_at->format('d-m-Y H:i') }}</small></td>
                                            <td>
                                                <a href="{{ route('settings.database.import.show', $import) }}" class="btn btn-sm btn-info" title="Detail">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                    @if($importHistory->hasPages())
                        <div class="mt-3">
                            {{ $importHistory->links() }}
                        </div>
                    @endif
                @else
                    <p class="text-muted text-center py-4">Belum ada riwayat import.</p>
                @endif
            </div>
        </div>
    </section>

    <style>
        .file-upload-area {
            border: 2px dashed #0d6efd;
            border-radius: 8px;
            background: #f8f9ff;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .file-upload-area:hover {
            border-color: #0056b3;
            background: #e7f1ff;
        }

        .file-upload-area.dragover {
            border-color: #198754;
            background: #d1e7dd;
        }
    </style>

    <script>
        let selectedFile = null;
        const fileUploadArea = document.getElementById('fileUploadArea');
        const fileInput = document.getElementById('fileInput');
        const submitBtn = document.getElementById('submitBtn');
        const fileInfo = document.getElementById('fileInfo');

        // Click to upload
        fileUploadArea.addEventListener('click', () => fileInput.click());

        // Drag and drop
        fileUploadArea.addEventListener('dragover', (e) => {
            e.preventDefault();
            fileUploadArea.classList.add('dragover');
        });

        fileUploadArea.addEventListener('dragleave', () => {
            fileUploadArea.classList.remove('dragover');
        });

        fileUploadArea.addEventListener('drop', (e) => {
            e.preventDefault();
            fileUploadArea.classList.remove('dragover');
            const files = e.dataTransfer.files;
            if (files.length > 0) {
                fileInput.files = files;
                handleFileSelect();
            }
        });

        fileInput.addEventListener('change', handleFileSelect);

        function handleFileSelect() {
            const file = fileInput.files[0];
            if (!file) return;

            selectedFile = file;
            const ext = file.name.split('.').pop().toLowerCase();
            const supportedFormats = {{ json_encode($supportedFormats) }};

            if (!supportedFormats.includes(ext)) {
                Toast.warning('Format file tidak didukung. Gunakan: ' + supportedFormats.join(', '));
                fileInput.value = '';
                return;
            }

            // Update UI
            document.getElementById('fileName').textContent = file.name;
            document.getElementById('fileFormat').textContent = ext.toUpperCase();
            fileInfo.style.display = 'block';

            // Show format-specific options
            if (ext === 'csv') {
                document.getElementById('tableSelectionGroup').style.display = 'block';
                document.getElementById('csvOptions').style.display = 'block';
                document.getElementById('excelOptions').style.display = 'none';
                document.getElementById('previewGroup').style.display = 'block';
            } else if (ext === 'json') {
                document.getElementById('tableSelectionGroup').style.display = 'block';
                document.getElementById('csvOptions').style.display = 'none';
                document.getElementById('excelOptions').style.display = 'none';
                document.getElementById('previewGroup').style.display = 'block';
            } else if (ext === 'xlsx') {
                document.getElementById('tableSelectionGroup').style.display = 'block';
                document.getElementById('csvOptions').style.display = 'none';
                document.getElementById('excelOptions').style.display = 'block';
                document.getElementById('previewGroup').style.display = 'block';
            } else if (ext === 'sql') {
                document.getElementById('tableSelectionGroup').style.display = 'none';
                document.getElementById('csvOptions').style.display = 'none';
                document.getElementById('excelOptions').style.display = 'none';
                document.getElementById('previewGroup').style.display = 'none';
            }

            submitBtn.disabled = false;
        }

        function previewData() {
            if (!selectedFile) return;

            const formData = new FormData();
            formData.append('file', selectedFile);

            document.getElementById('previewModal').dispatchEvent(new Event('show.bs.modal'));

            fetch('{{ route("settings.database.import.preview") }}', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}'
                },
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    let html = `<p><strong>Format:</strong> ${data.format}</p>`;
                    if (data.preview.headers && data.preview.headers.length > 0) {
                        html += '<p><strong>Kolom:</strong> ' + data.preview.headers.join(', ') + '</p>';
                    }
                    html += '<p><strong>Total Records:</strong> ' + data.preview.total_rows + '</p>';
                    if (data.preview.preview && data.preview.preview.length > 0) {
                        html += '<div class="table-responsive"><table class="table table-sm"><thead><tr>';
                        Object.keys(data.preview.preview[0]).forEach(key => {
                            html += '<th>' + key + '</th>';
                        });
                        html += '</tr></thead><tbody>';
                        data.preview.preview.forEach(row => {
                            html += '<tr>';
                            Object.values(row).forEach(val => {
                                html += '<td>' + (val || '-') + '</td>';
                            });
                            html += '</tr>';
                        });
                        html += '</tbody></table></div>';
                    }
                    document.getElementById('previewContent').innerHTML = html;
                    new bootstrap.Modal(document.getElementById('previewModal')).show();
                } else {
                    Toast.error('Preview gagal: ' + (data.error || 'Terjadi kesalahan'));
                }
            })
            .catch(error => {
                console.error('Error:', error);
                Toast.error('Terjadi kesalahan saat preview data');
            });
        }

        function submitImport() {
            document.getElementById('previewModal').dispatchEvent(new Event('hide.bs.modal'));
            document.getElementById('importForm').submit();
        }

@endpush
