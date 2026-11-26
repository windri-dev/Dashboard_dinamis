@extends('layouts.app')

@section('content')
    <section class="roles-section">
        <div class="roles-header">
            <div>
                <h1 class="page-title">
                    @if(isset($schedule))
                        Edit Jadwal Backup: {{ $schedule->name }}
                    @else
                        Buat Jadwal Backup Baru
                    @endif
                </h1>
                <p class="text-muted">Atur backup database untuk berjalan secara otomatis secara berkala.</p>
            </div>
            <a href="{{ route('settings.backups.scheduleIndex') }}" class="btn btn-secondary">
                <i class="fas fa-arrow-left me-2"></i>Kembali
            </a>
        </div>

        <div class="card">
            <div class="card-body">
                <form action="{{ isset($schedule) ? route('settings.backups.scheduleUpdate', $schedule) : route('settings.backups.scheduleStore') }}" method="POST">
                    @csrf
                    @if(isset($schedule))
                        @method('PUT')
                    @endif

                    <div class="row">
                        <!-- Left Column: Basic Info -->
                        <div class="col-md-6">
                            <!-- Nama Jadwal -->
                            <div class="mb-4">
                                <label for="name" class="form-label">
                                    <i class="fas fa-tag me-2 text-primary"></i>Nama Jadwal
                                </label>
                                <input type="text" class="form-control @error('name') is-invalid @enderror" 
                                       id="name" name="name" placeholder="Contoh: Backup Harian"
                                       value="{{ old('name', $schedule->name ?? '') }}" required>
                                @error('name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Frekuensi -->
                            <div class="mb-4">
                                <label for="frequency" class="form-label">
                                    <i class="fas fa-calendar-alt me-2 text-primary"></i>Frekuensi
                                </label>
                                <select class="form-select @error('frequency') is-invalid @enderror" 
                                        id="frequency" name="frequency" onchange="updateFrequencyFields()" required>
                                    <option value="">-- Pilih Frekuensi --</option>
                                    <option value="daily" {{ old('frequency', $schedule->frequency ?? '') === 'daily' ? 'selected' : '' }}>Harian</option>
                                    <option value="weekly" {{ old('frequency', $schedule->frequency ?? '') === 'weekly' ? 'selected' : '' }}>Mingguan</option>
                                    <option value="monthly" {{ old('frequency', $schedule->frequency ?? '') === 'monthly' ? 'selected' : '' }}>Bulanan</option>
                                </select>
                                @error('frequency')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Waktu Eksekusi -->
                            <div class="mb-4">
                                <label for="time" class="form-label">
                                    <i class="fas fa-clock me-2 text-primary"></i>Waktu Eksekusi
                                </label>
                                <input type="time" class="form-control @error('time') is-invalid @enderror" 
                                       id="time" name="time" value="{{ old('time', $schedule->time ?? '02:00') }}" required>
                                @error('time')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Day of Week (untuk Weekly) -->
                            <div class="mb-4" id="dayOfWeekGroup" style="display: none;">
                                <label for="day_of_week" class="form-label">
                                    <i class="fas fa-calendar-day me-2 text-primary"></i>Hari Dalam Minggu
                                </label>
                                <select class="form-select @error('day_of_week') is-invalid @enderror" 
                                        id="day_of_week" name="day_of_week">
                                    <option value="0" {{ old('day_of_week', $schedule->day_of_week ?? '') === '0' || old('day_of_week', $schedule->day_of_week ?? '') === 0 ? 'selected' : '' }}>Minggu</option>
                                    <option value="1" {{ old('day_of_week', $schedule->day_of_week ?? '') === '1' || old('day_of_week', $schedule->day_of_week ?? '') === 1 ? 'selected' : '' }}>Senin</option>
                                    <option value="2" {{ old('day_of_week', $schedule->day_of_week ?? '') === '2' || old('day_of_week', $schedule->day_of_week ?? '') === 2 ? 'selected' : '' }}>Selasa</option>
                                    <option value="3" {{ old('day_of_week', $schedule->day_of_week ?? '') === '3' || old('day_of_week', $schedule->day_of_week ?? '') === 3 ? 'selected' : '' }}>Rabu</option>
                                    <option value="4" {{ old('day_of_week', $schedule->day_of_week ?? '') === '4' || old('day_of_week', $schedule->day_of_week ?? '') === 4 ? 'selected' : '' }}>Kamis</option>
                                    <option value="5" {{ old('day_of_week', $schedule->day_of_week ?? '') === '5' || old('day_of_week', $schedule->day_of_week ?? '') === 5 ? 'selected' : '' }}>Jumat</option>
                                    <option value="6" {{ old('day_of_week', $schedule->day_of_week ?? '') === '6' || old('day_of_week', $schedule->day_of_week ?? '') === 6 ? 'selected' : '' }}>Sabtu</option>
                                </select>
                                @error('day_of_week')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Day of Month (untuk Monthly) -->
                            <div class="mb-4" id="dayOfMonthGroup" style="display: none;">
                                <label for="day_of_month" class="form-label">
                                    <i class="fas fa-calendar me-2 text-primary"></i>Tanggal Dalam Bulan
                                </label>
                                <input type="number" class="form-control @error('day_of_month') is-invalid @enderror" 
                                       id="day_of_month" name="day_of_month" min="1" max="31"
                                       value="{{ old('day_of_month', $schedule->day_of_month ?? 1) }}">
                                @error('day_of_month')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <!-- Right Column: Settings -->
                        <div class="col-md-6">
                            <!-- Tipe Backup -->
                            <div class="mb-4">
                                <label for="backup_type" class="form-label">
                                    <i class="fas fa-database me-2 text-primary"></i>Tipe Backup
                                </label>
                                <select class="form-select @error('backup_type') is-invalid @enderror" 
                                        id="backup_type" name="backup_type" onchange="toggleTableSelection()" required>
                                    <option value="full" {{ old('backup_type', $schedule->backup_type ?? '') === 'full' ? 'selected' : '' }}>Full Backup (Semua Tabel)</option>
                                    <option value="selective" {{ old('backup_type', $schedule->backup_type ?? '') === 'selective' ? 'selected' : '' }}>Selective Backup (Pilih Tabel)</option>
                                </select>
                                @error('backup_type')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Tables Selection (untuk Selective) -->
                            <div class="mb-4" id="tablesGroup" style="display: none;">
                                <label class="form-label">
                                    <i class="fas fa-table me-2 text-primary"></i>Pilih Tabel
                                </label>
                                <div class="table-selection-container">
                                    @foreach($tables as $table)
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="tables_to_backup[]" 
                                                   value="{{ $table->table_name }}" id="table_{{ $table->id }}"
                                                   {{ in_array($table->table_name, old('tables_to_backup', $schedule->tables_to_backup ?? [])) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="table_{{ $table->id }}">
                                                {{ $table->name }} <small class="text-muted">({{ $table->table_name }})</small>
                                            </label>
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            <!-- Keep Last Backups -->
                            <div class="mb-4">
                                <label for="keep_last_backups" class="form-label">
                                    <i class="fas fa-history me-2 text-primary"></i>Simpan Backup Terakhir
                                </label>
                                <div class="input-group">
                                    <input type="number" class="form-control @error('keep_last_backups') is-invalid @enderror" 
                                           id="keep_last_backups" name="keep_last_backups" min="1" value="{{ old('keep_last_backups', $schedule->keep_last_backups ?? 5) }}" required>
                                    <span class="input-group-text">file</span>
                                </div>
                                <small class="text-muted">Backup lama akan dihapus otomatis.</small>
                                @error('keep_last_backups')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            @if(isset($schedule))
                                <!-- Schedule Status -->
                                <div class="mb-4">
                                    <div class="form-check form-switch p-0" style="padding-left: 2.5em !important;">
                                        <input class="form-check-input" type="checkbox" name="is_active" id="is_active" 
                                               value="1" {{ old('is_active', $schedule->is_active) ? 'checked' : '' }}
                                               style="margin-left: -2.5em;">
                                        <label class="form-check-label ms-2" for="is_active">
                                            Aktifkan jadwal ini
                                        </label>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="hr-dashed mt-2 mb-4"></div>

                    <!-- Submit Buttons -->
                    <div class="d-flex gap-2 justify-content-end">
                        <a href="{{ route('settings.backups.scheduleIndex') }}" class="btn btn-secondary">
                            Batal
                        </a>
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="fas fa-save me-2"></i>{{ isset($schedule) ? 'Simpan Perubahan' : 'Buat Jadwal' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </section>

    <style>
        .table-selection-container {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 6px;
            border: 1px solid #dee2e6;
            max-height: 250px;
            overflow-y: auto;
        }
        .hr-dashed {
            border-top: 1px dashed #dee2e6;
            width: 100%;
        }
    </style>

    <script>
        function updateFrequencyFields() {
            const frequency = document.getElementById('frequency').value;
            document.getElementById('dayOfWeekGroup').style.display = frequency === 'weekly' ? 'block' : 'none';
            document.getElementById('dayOfMonthGroup').style.display = frequency === 'monthly' ? 'block' : 'none';
        }

        function toggleTableSelection() {
            const backupType = document.getElementById('backup_type').value;
            document.getElementById('tablesGroup').style.display = backupType === 'selective' ? 'block' : 'none';
        }

        document.addEventListener('DOMContentLoaded', function() {
            updateFrequencyFields();
            toggleTableSelection();
        });
    </script>
@endsection
