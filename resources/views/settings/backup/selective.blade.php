@extends('layouts.app')

@section('content')
    <section class="roles-section">
        <div class="roles-header">
            <div>
                <h1 class="page-title">Buat Backup Selektif</h1>
                <p class="text-muted">Pilih tabel mana saja yang ingin di-backup secara manual.</p>
            </div>
            <a href="{{ route('settings.backups.index') }}" class="btn btn-secondary">
                <i class="fas fa-arrow-left me-2"></i>Kembali
            </a>
        </div>

        <div class="card">
            <div class="card-body">
                <form action="{{ route('settings.backups.storeSelective') }}" method="POST" onsubmit="return validateForm();">
                    @csrf

                    <!-- Backup Name -->
                    <div class="mb-4">
                        <label for="name" class="form-label">
                            <i class="fas fa-tag me-2 text-primary"></i>Nama Backup
                        </label>
                        <input type="text" class="form-control @error('name') is-invalid @enderror" 
                               id="name" name="name" placeholder="Contoh: Backup Pelanggan 13-02-2026"
                               value="{{ old('name') }}" required>
                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Tables Selection -->
                    <div class="mb-4">
                        <label class="form-label">
                            <i class="fas fa-database me-2 text-primary"></i>Pilih Tabel
                        </label>
                        <p class="text-muted small mb-3">Pilih minimal 1 tabel untuk di-backup</p>

                        <div class="table-selection-container">
                            @if($tables->count() > 0)
                                <div class="row">
                                    @foreach($tables as $table)
                                        <div class="col-md-6 mb-3">
                                            <div class="form-check table-check-item">
                                                <input class="form-check-input table-checkbox" type="checkbox" 
                                                       name="tables[]" value="{{ $table->table_name }}"
                                                       id="table_{{ $table->id }}" {{ in_array($table->table_name, old('tables', [])) ? 'checked' : '' }}>
                                                <label class="form-check-label w-100 cursor-pointer" for="table_{{ $table->id }}">
                                                    <i class="fas fa-table me-2 text-secondary"></i>
                                                    <strong>{{ $table->name }}</strong>
                                                    <span class="text-muted small d-block ms-4">{{ $table->table_name }}</span>
                                                </label>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>

                                @error('tables')
                                    <div class="alert alert-danger mt-3">{{ $message }}</div>
                                @enderror
                            @else
                                <div class="alert alert-info">
                                    <i class="fas fa-info-circle me-2"></i>
                                    Belum ada tabel yang tersedia. <a href="{{ route('settings.dynamic-tables.create') }}">Buat tabel terlebih dahulu</a>.
                                </div>
                            @endif
                        </div>

                        <!-- Select All / Deselect All -->
                        @if($tables->count() > 0)
                            <div class="mt-3 d-flex gap-2">
                                <button type="button" class="btn btn-sm btn-outline-info" id="selectAllBtn">
                                    <i class="fas fa-check-double me-1"></i>Pilih Semua
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-secondary" id="deselectAllBtn">
                                    <i class="fas fa-times me-1"></i>Batal Pilih
                                </button>
                            </div>
                        @endif
                    </div>

                    <div class="hr-dashed mt-2 mb-4"></div>

                    <!-- Summary & Submit -->
                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                        <div id="summary" class="badge bg-light text-dark p-2 border">Pilih tabel yang ingin di-backup</div>
                        
                        <div class="d-flex gap-2">
                            <a href="{{ route('settings.backups.index') }}" class="btn btn-secondary">
                                Batal
                            </a>
                            <button type="submit" class="btn btn-primary px-4" id="submitBtn" disabled>
                                <i class="fas fa-save me-2"></i>Buat Backup
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </section>

    <style>
        .table-selection-container {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            border: 1px solid #dee2e6;
            max-height: 400px;
            overflow-y: auto;
        }

        .table-check-item {
            padding: 12px;
            background: white;
            border-radius: 6px;
            border: 1px solid #e9ecef;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
        }

        .table-check-item:hover {
            border-color: var(--color-primary);
            background: rgba(14, 41, 84, 0.05);
        }

        .table-check-item input:checked + label {
            color: var(--color-primary);
        }

        .cursor-pointer {
            cursor: pointer;
        }

        .hr-dashed {
            border-top: 1px dashed #dee2e6;
            width: 100%;
        }
    </style>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const checkboxes = document.querySelectorAll('.table-checkbox');
            const submitBtn = document.getElementById('submitBtn');
            const summary = document.getElementById('summary');
            const selectAllBtn = document.getElementById('selectAllBtn');
            const deselectAllBtn = document.getElementById('deselectAllBtn');

            function updateSummary() {
                const selected = Array.from(checkboxes).filter(cb => cb.checked).length;
                if (selected > 0) {
                    summary.textContent = `${selected} tabel dipilih`;
                    summary.className = 'badge bg-primary text-white p-2';
                    if (submitBtn) submitBtn.disabled = false;
                } else {
                    summary.textContent = 'Pilih tabel yang ingin di-backup';
                    summary.className = 'badge bg-light text-dark p-2 border';
                    if (submitBtn) submitBtn.disabled = true;
                }
            }

            checkboxes.forEach(checkbox => {
                checkbox.addEventListener('change', updateSummary);
            });

            if (selectAllBtn) {
                selectAllBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    checkboxes.forEach(cb => cb.checked = true);
                    updateSummary();
                });
            }

            if (deselectAllBtn) {
                deselectAllBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    checkboxes.forEach(cb => cb.checked = false);
                    updateSummary();
                });
            }

            updateSummary();
        });

        function validateForm() {
            const selected = document.querySelectorAll('.table-checkbox:checked').length;
            if (selected === 0) {
                alert('Pilih minimal 1 tabel untuk di-backup');
                return false;
            }
            return confirm(`Backup ${selected} tabel ini sekarang?`);
        }
    </script>
@endsection
