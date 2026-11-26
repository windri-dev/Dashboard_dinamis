@extends('layouts.app')

@section('title', 'Kolom Tabel - ' . $dynamicTable->name)

@section('content')

<!-- Modern Alert Container -->
<div id="alertContainer" style="position: fixed; top: 20px; right: 20px; z-index: 9999; max-width: 400px;">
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

<div class="container-fluid">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <div>
                <h1 class="card-title mb-0">
                    <i class="fas fa-table me-2"></i>Kolom: {{ $dynamicTable->name }}
                </h1>
                <p class="mb-0 text-muted">Kelola struktur kolom tabel <code>{{ $dynamicTable->table_name }}</code></p>
            </div>
            <div>
                <button type="button" class="btn btn-primary" onclick="openAddModal()">
                    <i class="fas fa-plus"></i> Tambah Kolom
                </button>
                <a href="{{ route('settings.dynamic-tables.index') }}" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Kembali
                </a>
            </div>
        </div>
    
        <div class="table-wrapper">
            <div class="table-group">
                <div class="table-group-header">
                    <h5 class="m-0">
                        <i class="fas fa-columns"></i> Daftar Kolom Tabel
                    </h5>
                </div>
                <div>
                    @if($dynamicTable->columns->count() > 0)
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped">
                                <thead class="table-dark">
                                    <tr>
                                        <th width="200">Nama Kolom</th>
                                        <th width="150">Database Column</th>
                                        <th width="120">Tipe Data</th>
                                        <th width="200">Properties</th>
                                        <th width="80">Urutan</th>
                                        <th width="80">Status</th>
                                        <th width="100">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($dynamicTable->columns->sortBy('order') as $column)
                                        <tr>
                                            <td>
                                                <strong>{{ $column->name }}</strong>
                                                @if($column->is_required)
                                                    <span class="badge bg-danger ms-1">Required</span>
                                                @endif
                                            </td>
                                            <td><code>{{ $column->column_name }}</code></td>
                                            <td>
                                                <span class="badge bg-info">{{ $column->type_label ?? ucfirst($column->type) }}</span>
                                                @if($column->type === 'enum' && $column->options)
                                                    <br><small class="text-muted mt-1">
                                                        Options: {{ implode(', ', $column->options['values'] ?? []) }}
                                                    </small>
                                                @endif
                                            </td>
                                            <td>
                                                <div class="d-flex flex-wrap gap-1">
                                                    @if($column->is_searchable)
                                                        <span class="badge bg-success">Searchable</span>
                                                    @endif
                                                    @if($column->is_sortable)
                                                        <span class="badge bg-primary">Sortable</span>
                                                    @endif
                                                    @if($column->show_in_list)
                                                        <span class="badge bg-info">Show in List</span>
                                                    @endif
                                                </div>
                                            </td>
                                            <td class="text-center">{{ $column->order }}</td>
                                            <td class="text-center">
                                                <span class="badge bg-{{ $column->is_active ? 'success' : 'danger' }}">
                                                    {{ $column->is_active ? 'Aktif' : 'Nonaktif' }}
                                                </span>
                                            </td>
                                            <td class="action-cell">
                                                <div class="action-buttons">
                                                    <div class="action-card-mini edit-card">
                                                        <button type="button" 
                                                                class="btn btn-sm btn-primary btn-action-card" 
                                                                onclick="openEditModalSafe(this)"
                                                                data-column-id="{{ $column->id }}"
                                                                data-column-name="{{ $column->name }}"
                                                                data-column-type="{{ $column->type }}"
                                                                data-column-order="{{ $column->order }}"
                                                                data-is-required="{{ $column->is_required ? '1' : '0' }}"
                                                                data-is-searchable="{{ $column->is_searchable ? '1' : '0' }}"
                                                                data-is-sortable="{{ $column->is_sortable ? '1' : '0' }}"
                                                                data-show-in-list="{{ $column->show_in_list ? '1' : '0' }}"
                                                                data-is-active="{{ $column->is_active ? '1' : '0' }}"
                                                                data-options='@json($column->options)'
                                                                title="Edit Kolom">
                                                            <i class="fas fa-edit"></i>
                                                        </button>
                                                    </div>
                                                    <div class="action-card-mini delete-card">
                                                        <button type="button" 
                                                                class="btn btn-sm btn-danger btn-action-card" 
                                                                onclick="deleteColumn({{ $column->id }})"
                                                                title="Hapus Kolom">
                                                            <i class="fas fa-trash"></i>
                                                        </button>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <div class="text-center py-5">
                            <i class="fas fa-columns fa-3x text-gray-300 mb-3"></i>
                            <h5 class="text-gray-500">Belum ada kolom</h5>
                            <p class="text-gray-400">Tambahkan kolom pertama untuk tabel {{ $dynamicTable->name }}</p>
                            <button type="button" class="btn btn-primary" onclick="openAddModal()">
                                <i class="fas fa-plus"></i> Tambah Kolom Pertama
                            </button>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add Column Modal -->
<div id="addColumnModal" class="modal" style="display: none; z-index: 9999; position: fixed; top: 0px; left: 0px; width: 100%; height: 100%; background-color: rgba(0, 0, 0, 0.5);">
    <div class="modal-content">
        <div class="modal-header">
            <h5 class="modal-title">
                <i class="fas fa-plus"></i> Tambah Kolom Baru
            </h5>
            <button type="button" class="close" onclick="closeModal('addColumnModal')">&times;</button>
        </div>
        <form id="addColumnForm" method="POST" action="{{ route('settings.dynamic-table-columns.store', $dynamicTable) }}">
            @csrf
            
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="add_name" class="form-label">
                                Nama Kolom <span class="text-danger">*</span>
                            </label>
                            <input type="text" class="form-control" id="add_name" name="name" required 
                                placeholder="Contoh: Nama Lengkap">
                        </div>
                    </div>
                    
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="add_type" class="form-label">
                                Tipe Data <span class="text-danger">*</span>
                            </label>
                            <select class="form-control" id="add_type" name="type" required onchange="toggleEnumOptions('add')">
                                <option value="">Pilih Tipe Data</option>
                                
                                <optgroup label="🔢 Auto Increment (Primary Key)">
                                    <option value="increments">ID Auto Increment (INT)</option>
                                    <option value="bigincrements">ID Auto Increment (BIGINT)</option>
                                    <option value="smallincrements">ID Auto Increment (SMALLINT)</option>
                                    <option value="tinyincrements">ID Auto Increment (TINYINT)</option>
                                </optgroup>
                                
                                <optgroup label="📝 Text & String">
                                    <option value="string">Text Pendek (VARCHAR)</option>
                                    <option value="char">Text Fixed Length (CHAR)</option>
                                    <option value="text">Text Panjang (TEXT)</option>
                                    <option value="mediumtext">Text Medium (MEDIUMTEXT)</option>
                                    <option value="longtext">Text Sangat Panjang (LONGTEXT)</option>
                                </optgroup>
                                
                                <optgroup label="🔢 Angka (Signed)">
                                    <option value="tinyint">Angka Sangat Kecil (-128 to 127)</option>
                                    <option value="smallint">Angka Kecil (-32,768 to 32,767)</option>
                                    <option value="integer">Angka Bulat (-2B to 2B)</option>
                                    <option value="bigint">Angka Bulat Besar (-9Q to 9Q)</option>
                                    <option value="decimal">Angka Desimal (DECIMAL)</option>
                                    <option value="float">Angka Pecahan (FLOAT)</option>
                                    <option value="double">Angka Pecahan Presisi Tinggi (DOUBLE)</option>
                                </optgroup>
                                
                                <optgroup label="➕ Angka (Unsigned - Positif Saja)">
                                    <option value="unsignedtinyint">Angka Kecil Positif (0 to 255)</option>
                                    <option value="unsignedsmallint">Angka Kecil Positif (0 to 65,535)</option>
                                    <option value="unsignedinteger">Angka Bulat Positif (0 to 4B)</option>
                                    <option value="unsignedbigint">Angka Besar Positif (0 to 18Q)</option>
                                    <option value="unsigneddecimal">Angka Desimal Positif</option>
                                </optgroup>
                                
                                <optgroup label="📅 Tanggal & Waktu">
                                    <option value="date">Tanggal (DATE)</option>
                                    <option value="time">Waktu (TIME)</option>
                                    <option value="datetime">Tanggal & Waktu (DATETIME)</option>
                                    <option value="timestamp">Timestamp (TIMESTAMP)</option>
                                    <option value="timestamptz">Timestamp dengan Timezone</option>
                                    <option value="year">Tahun (YEAR)</option>
                                </optgroup>
                                
                                <optgroup label="✅ Boolean & Pilihan">
                                    <option value="boolean">Ya/Tidak (BOOLEAN)</option>
                                    <option value="enum">Pilihan Terbatas (ENUM)</option>
                                </optgroup>
                                
                                <optgroup label="🗂️ Data Terstruktur">
                                    <option value="json">Data JSON</option>
                                    <option value="jsonb">Data JSON Binary (PostgreSQL)</option>
                                </optgroup>
                                
                                <optgroup label="📁 Binary & Files">
                                    <option value="binary">Data Binary (BLOB)</option>
                                    <option value="longbinary">Data Binary Besar (LONGBLOB)</option>
                                    <option value="file">📎 File Upload</option>
                                    <option value="image">🖼️ Image Upload</option>
                                </optgroup>
                                
                                <optgroup label="🆔 Identifiers">
                                    <option value="uuid">UUID (Universal Unique ID)</option>
                                    <option value="ulid">ULID (Sortable Unique ID)</option>
                                </optgroup>
                                
                                <optgroup label="🌐 Network">
                                    <option value="ipaddress">IP Address</option>
                                    <option value="macaddress">MAC Address</option>
                                </optgroup>
                                
                                <optgroup label="📐 Geometry (MySQL 5.7+)">
                                    <option value="geometry">Geometry Data</option>
                                    <option value="point">Point Coordinates</option>
                                    <option value="linestring">Line String</option>
                                    <option value="polygon">Polygon</option>
                                    <option value="multipoint">Multiple Points</option>
                                    <option value="multilinestring">Multiple Lines</option>
                                    <option value="multipolygon">Multiple Polygons</option>
                                    <option value="geometrycollection">Geometry Collection</option>
                                </optgroup>
                                
                                <optgroup label="📧 Form Input Types">
                                    <option value="email">Email Address</option>
                                    <option value="url">URL/Link</option>
                                    <option value="password">Password (Encrypted)</option>
                                </optgroup>
                                
                                <optgroup label="🖼️ UI Components">
                                    <option value="select">Dropdown Select</option>
                                    <option value="radio">Radio Button</option>
                                    <option value="checkbox">Checkbox</option>
                                </optgroup>
                            </select>
                        </div>
                    </div>
                </div>
                
                <div class="alert alert-warning mt-2" id="autoIncrementWarning" style="display: none;" role="alert">
                    <strong>⚠️ Perhatian:</strong> MySQL hanya mengizinkan <strong>SATU</strong> kolom auto increment per tabel. 
                    Jika tabel sudah memiliki kolom auto increment (seperti 'id'), gunakan tipe data 
                    <code>integer</code> atau <code>unsignedinteger</code> sebagai gantinya.
                </div>

                <div class="alert alert-info mt-2" id="enumWarning" style="display: none;" role="alert">
                    <strong>Catatan:</strong> Jika menggunakan tipe data <code>enum</code>, 
                    pastikan penulisan opsi enum sudah benar sejak awal.
                </div>
                
                <div class="form-group" id="add_enum_options" style="display: none;">
                    <label class="form-label">
                        Pilihan Enum <span class="text-danger">*</span>
                    </label>
                    <div id="add_enum_values">
                        <div class="input-group mb-2">
                            <input type="text" class="form-control" name="options[values][]" placeholder="Pilihan 1">
                            <button type="button" class="btn btn-outline-danger" onclick="removeEnumOption(this)">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                        <div class="input-group mb-2">
                            <input type="text" class="form-control" name="options[values][]" placeholder="Pilihan 2">
                            <button type="button" class="btn btn-outline-danger" onclick="removeEnumOption(this)">
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    </div>
                    <button type="button" class="btn btn-sm btn-outline-primary" onclick="addEnumOption('add')">
                        <i class="fas fa-plus"></i> Tambah Pilihan
                    </button>
                </div>
                
                <div class="row">
                    <div class="col-md-3">
                        <div class="form-group">
                            <label for="add_order" class="form-label">
                                Urutan <span class="text-danger">*</span>
                            </label>
                            <input type="number" class="form-control" id="add_order" name="order" 
                                value="0" min="0" required>
                        </div>
                    </div>
                    
                    <div class="col-md-9">
                        <label class="form-label">Pengaturan Kolom</label>
                        <div class="row">
                            <div class="col-6">
                                <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 8px;">
                                    <label for="add_is_required" style="font-weight: 700; text-transform: uppercase; margin-bottom: 0; cursor: pointer; font-size: 13px;">Wajib Diisi</label>
                                    <input type="checkbox" id="add_is_required" name="is_required" value="1" style="width: 16px; height: 16px; cursor: pointer;">
                                </div>
                                <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 8px;">
                                    <label for="add_is_searchable" style="font-weight: 700; text-transform: uppercase; margin-bottom: 0; cursor: pointer; font-size: 13px;">Bisa Dicari</label>
                                    <input type="checkbox" id="add_is_searchable" name="is_searchable" value="1" checked style="width: 16px; height: 16px; cursor: pointer;">
                                </div>
                            </div>
                            <div class="col-6">
                                <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 8px;">
                                    <label for="add_is_sortable" style="font-weight: 700; text-transform: uppercase; margin-bottom: 0; cursor: pointer; font-size: 13px;">Bisa Diurutkan</label>
                                    <input type="checkbox" id="add_is_sortable" name="is_sortable" value="1" checked style="width: 16px; height: 16px; cursor: pointer;">
                                </div>
                                <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 8px;">
                                    <label for="add_show_in_list" style="font-weight: 700; text-transform: uppercase; margin-bottom: 0; cursor: pointer; font-size: 13px;">Tampil di List</label>
                                    <input type="checkbox" id="add_show_in_list" name="show_in_list" value="1" checked style="width: 16px; height: 16px; cursor: pointer;">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('addColumnModal')">
                    Batal
                </button>
                <button type="submit" class="btn btn-primary" id="addSubmitBtn">
                    <i class="fas fa-save"></i> Simpan Kolom
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Column Modal -->
<div id="editColumnModal" class="modal" style="display: none; z-index: 9999; position: fixed; top: 0px; left: 0px; width: 100%; height: 100%; background-color: rgba(0, 0, 0, 0.5);">
    <div class="modal-content">
        <div class="modal-header">
            <h5 class="modal-title">
                <i class="fas fa-edit"></i> Edit Kolom
            </h5>
            <button type="button" class="close" onclick="closeModal('editColumnModal')">&times;</button>
        </div>
        <form id="editColumnForm" method="POST">
            @csrf
            @method('PUT')
            
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="edit_name" class="form-label">
                                Nama Kolom <span class="text-danger">*</span>
                            </label>
                            <input type="text" class="form-control" id="edit_name" name="name" required>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="form-group">
                            <label for="edit_type" class="form-label">
                                Tipe Data <span class="text-danger">*</span>
                            </label>
                            <select class="form-control" id="edit_type" name="type" required onchange="toggleEnumOptions('edit')">
                                <option value="">Pilih Tipe Data</option>
                                
                                <optgroup label="🔢 Auto Increment (Primary Key)">
                                    <option value="increments">ID Auto Increment (INT)</option>
                                    <option value="bigincrements">ID Auto Increment (BIGINT)</option>
                                    <option value="smallincrements">ID Auto Increment (SMALLINT)</option>
                                    <option value="tinyincrements">ID Auto Increment (TINYINT)</option>
                                </optgroup>
                                
                                <optgroup label="📝 Text & String">
                                    <option value="string">Text Pendek (VARCHAR)</option>
                                    <option value="char">Text Fixed Length (CHAR)</option>
                                    <option value="text">Text Panjang (TEXT)</option>
                                    <option value="mediumtext">Text Medium (MEDIUMTEXT)</option>
                                    <option value="longtext">Text Sangat Panjang (LONGTEXT)</option>
                                </optgroup>
                                
                                <optgroup label="🔢 Angka (Signed)">
                                    <option value="tinyint">Angka Sangat Kecil (-128 to 127)</option>
                                    <option value="smallint">Angka Kecil (-32,768 to 32,767)</option>
                                    <option value="integer">Angka Bulat (-2B to 2B)</option>
                                    <option value="bigint">Angka Bulat Besar (-9Q to 9Q)</option>
                                    <option value="decimal">Angka Desimal (DECIMAL)</option>
                                    <option value="float">Angka Pecahan (FLOAT)</option>
                                    <option value="double">Angka Pecahan Presisi Tinggi (DOUBLE)</option>
                                </optgroup>
                                
                                <optgroup label="➕ Angka (Unsigned - Positif Saja)">
                                    <option value="unsignedtinyint">Angka Kecil Positif (0 to 255)</option>
                                    <option value="unsignedsmallint">Angka Kecil Positif (0 to 65,535)</option>
                                    <option value="unsignedinteger">Angka Bulat Positif (0 to 4B)</option>
                                    <option value="unsignedbigint">Angka Besar Positif (0 to 18Q)</option>
                                    <option value="unsigneddecimal">Angka Desimal Positif</option>
                                </optgroup>
                                
                                <optgroup label="📅 Tanggal & Waktu">
                                    <option value="date">Tanggal (DATE)</option>
                                    <option value="time">Waktu (TIME)</option>
                                    <option value="datetime">Tanggal & Waktu (DATETIME)</option>
                                    <option value="timestamp">Timestamp (TIMESTAMP)</option>
                                    <option value="timestamptz">Timestamp dengan Timezone</option>
                                    <option value="year">Tahun (YEAR)</option>
                                </optgroup>
                                
                                <optgroup label="✅ Boolean & Pilihan">
                                    <option value="boolean">Ya/Tidak (BOOLEAN)</option>
                                    <option value="enum">Pilihan Terbatas (ENUM)</option>
                                </optgroup>
                                
                                <optgroup label="🗂️ Data Terstruktur">
                                    <option value="json">Data JSON</option>
                                    <option value="jsonb">Data JSON Binary (PostgreSQL)</option>
                                </optgroup>
                                
                                <optgroup label="📁 Binary & Files">
                                    <option value="binary">Data Binary (BLOB)</option>
                                    <option value="longbinary">Data Binary Besar (LONGBLOB)</option>
                                    <option value="file">📎 File Upload</option>
                                    <option value="image">🖼️ Image Upload</option>
                                </optgroup>
                                
                                <optgroup label="🆔 Identifiers">
                                    <option value="uuid">UUID (Universal Unique ID)</option>
                                    <option value="ulid">ULID (Sortable Unique ID)</option>
                                </optgroup>
                                
                                <optgroup label="🌐 Network">
                                    <option value="ipaddress">IP Address</option>
                                    <option value="macaddress">MAC Address</option>
                                </optgroup>
                                
                                <optgroup label="📐 Geometry (MySQL 5.7+)">
                                    <option value="geometry">Geometry Data</option>
                                    <option value="point">Point Coordinates</option>
                                    <option value="linestring">Line String</option>
                                    <option value="polygon">Polygon</option>
                                    <option value="multipoint">Multiple Points</option>
                                    <option value="multilinestring">Multiple Lines</option>
                                    <option value="multipolygon">Multiple Polygons</option>
                                    <option value="geometrycollection">Geometry Collection</option>
                                </optgroup>
                                
                                <optgroup label="📧 Form Input Types">
                                    <option value="email">Email Address</option>
                                    <option value="url">URL/Link</option>
                                    <option value="password">Password (Encrypted)</option>
                                </optgroup>
                                
                                <optgroup label="🖼️ UI Components">
                                    <option value="select">Dropdown Select</option>
                                    <option value="radio">Radio Button</option>
                                    <option value="checkbox">Checkbox</option>
                                </optgroup>
                            </select>
                            <small class="text-muted">Pastikan perubahan tipe data sesuai kebutuhan.</small>
                        </div>
                    </div>
                </div>
                
                <div class="form-group" id="edit_enum_options" style="display: none;">
                    <label class="form-label">Pilihan Enum</label>
                    <div id="edit_enum_values"></div>
                    <button type="button" class="btn btn-sm btn-outline-primary" onclick="addEnumOption('edit')">
                        <i class="fas fa-plus"></i> Tambah Pilihan
                    </button>
                </div>
                
                <div class="alert alert-warning mt-2" id="editAutoIncrementWarning" style="display: none;" role="alert">
                    <strong>⚠️ Perhatian:</strong> MySQL hanya mengizinkan <strong>SATU</strong> kolom auto increment per tabel. 
                    Jika tabel sudah memiliki kolom auto increment (seperti 'id'), gunakan tipe data 
                    <code>integer</code> atau <code>unsignedinteger</code> sebagai gantinya.
                </div>
                
                <div class="row">
                    <div class="col-md-3">
                        <div class="form-group">
                            <label for="edit_order" class="form-label">
                                Urutan <span class="text-danger">*</span>
                            </label>
                            <input type="number" class="form-control" id="edit_order" name="order" 
                                min="0" required>
                        </div>
                    </div>
                    
                    <div class="col-md-9">
                        <label class="form-label">Pengaturan Kolom</label>
                        <div class="row">
                            <div class="col-6">
                                <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 8px;">
                                    <label for="edit_is_required" style="font-weight: 700; text-transform: uppercase; margin-bottom: 0; cursor: pointer; font-size: 13px;">Wajib Diisi</label>
                                    <input type="checkbox" id="edit_is_required" name="is_required" value="1" style="width: 16px; height: 16px; cursor: pointer;">
                                </div>
                                <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 8px;">
                                    <label for="edit_is_searchable" style="font-weight: 700; text-transform: uppercase; margin-bottom: 0; cursor: pointer; font-size: 13px;">Bisa Dicari</label>
                                    <input type="checkbox" id="edit_is_searchable" name="is_searchable" value="1" style="width: 16px; height: 16px; cursor: pointer;">
                                </div>
                            </div>
                            <div class="col-6">
                                <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 8px;">
                                    <label for="edit_is_sortable" style="font-weight: 700; text-transform: uppercase; margin-bottom: 0; cursor: pointer; font-size: 13px;">Bisa Diurutkan</label>
                                    <input type="checkbox" id="edit_is_sortable" name="is_sortable" value="1" style="width: 16px; height: 16px; cursor: pointer;">
                                </div>
                                <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 8px;">
                                    <label for="edit_show_in_list" style="font-weight: 700; text-transform: uppercase; margin-bottom: 0; cursor: pointer; font-size: 13px;">Tampil di List</label>
                                    <input type="checkbox" id="edit_show_in_list" name="show_in_list" value="1" style="width: 16px; height: 16px; cursor: pointer;">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <div class="row mt-3">
                    <div class="col-md-12">
                        <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 8px;">
                            <label for="edit_is_active" style="font-weight: 700; text-transform: uppercase; margin-bottom: 0; cursor: pointer; font-size: 13px;">Kolom Aktif</label>
                            <input type="checkbox" id="edit_is_active" name="is_active" value="1" style="width: 16px; height: 16px; cursor: pointer;">
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" onclick="closeModal('editColumnModal')">
                    Batal
                </button>
                <button type="submit" class="btn btn-primary" id="editSubmitBtn">
                    <i class="fas fa-save"></i> Update Kolom
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    function closeAllModals() {
        const modals = ['addColumnModal', 'editColumnModal'];
        modals.forEach(modalId => {
            const modal = document.getElementById(modalId);
            if (modal) {
                modal.style.display = 'none';
                modal.classList.remove('show');
            }
        });
        // Restore body scroll
        document.body.style.overflow = '';
    }

    function closeModal(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) {
            modal.style.display = 'none';
            modal.classList.remove('show');
            
            // Restore body scroll
            document.body.style.overflow = '';
        }
    }

    function openAddModal() {
        closeAllModals();
        const form = document.getElementById('addColumnForm');
        if (form) form.reset();
        
        const searchable = document.getElementById('add_is_searchable');
        const sortable = document.getElementById('add_is_sortable');
        const showInList = document.getElementById('add_show_in_list');
        const order = document.getElementById('add_order');
        
        if (searchable) searchable.checked = true;
        if (sortable) sortable.checked = true;
        if (showInList) showInList.checked = true;
        if (order) order.value = 0;
        
        toggleEnumOptions('add');
        
        const modal = document.getElementById('addColumnModal');
        if (modal) {
            modal.style.display = 'block';
            modal.classList.add('show');
            
            // Prevent body scroll when modal is open
            document.body.style.overflow = 'hidden';
        }
    }

    function openEditModalSafe(button) {
        try {
            const columnData = {
                id: button.dataset.columnId,
                name: button.dataset.columnName,
                type: button.dataset.columnType,
                order: button.dataset.columnOrder,
                is_required: button.dataset.isRequired === '1',
                is_searchable: button.dataset.isSearchable === '1',
                is_sortable: button.dataset.isSortable === '1',
                show_in_list: button.dataset.showInList === '1',
                is_active: button.dataset.isActive === '1',
                options: JSON.parse(button.dataset.options || '{}')
            };
            
            openEditModal(columnData.id, columnData);
        } catch (error) {
            console.error('Error parsing column data:', error);
            alert('Gagal memuat data kolom');
        }
    }

    function openEditModal(id, column) {
        closeAllModals();
        
        const form = document.getElementById('editColumnForm');
        if (form) form.action = '/settings/table-columns/' + id;
        
        const nameField = document.getElementById('edit_name');
        const typeField = document.getElementById('edit_type');
        const orderField = document.getElementById('edit_order');
        
        if (nameField) nameField.value = column.name || '';
        if (typeField) typeField.value = column.type || '';
        if (orderField) orderField.value = column.order || 0;
        
        const checkboxFields = [
            { id: 'edit_is_required', value: column.is_required },
            { id: 'edit_is_searchable', value: column.is_searchable },
            { id: 'edit_is_sortable', value: column.is_sortable },
            { id: 'edit_show_in_list', value: column.show_in_list },
            { id: 'edit_is_active', value: column.is_active }
        ];
        
        checkboxFields.forEach(field => {
            const element = document.getElementById(field.id);
            if (element) element.checked = field.value || false;
        });
        
        handleEditEnumOptions(column);
        toggleEnumOptions('edit', true);
        
        const modal = document.getElementById('editColumnModal');
        if (modal) {
            modal.style.display = 'block';
            modal.classList.add('show');
            
            // Prevent body scroll when modal is open
            document.body.style.overflow = 'hidden';
        }
    }

    function handleEditEnumOptions(column) {
        const enumOptionsDiv = document.getElementById('edit_enum_options');
        const enumValuesContainer = document.getElementById('edit_enum_values');
        
        if (!enumOptionsDiv || !enumValuesContainer) return;
        
        enumValuesContainer.innerHTML = '';
        
        const hasExistingValues = column.options && column.options.values && Array.isArray(column.options.values) && column.options.values.length > 0;
        const isOptionType = column.type === 'enum' || column.type === 'select' || column.type === 'radio' || column.type === 'checkbox';
        
        if (hasExistingValues || isOptionType) {
            enumOptionsDiv.style.display = 'block';
            
            if (hasExistingValues) {
                column.options.values.forEach(function(value) {
                    if (value && value.trim()) {
                        addEnumOptionWithValue('edit', value);
                    }
                });
            } else {
                addEnumOptionWithValue('edit', '');
                addEnumOptionWithValue('edit', '');
            }
        } else {
            enumOptionsDiv.style.display = 'none';
        }
    }

    function addEnumOptionWithValue(prefix, value = '') {
        const container = document.getElementById(prefix + '_enum_values');
        if (!container) return;
        
        const div = document.createElement('div');
        div.className = 'input-group mb-2';
        div.innerHTML = `
            <input type="text" class="form-control" name="options[values][]" value="${value}" placeholder="Pilihan">
            <button type="button" class="btn btn-outline-danger" onclick="removeEnumOption(this)">
                <i class="fas fa-times"></i>
            </button>
        `;
        container.appendChild(div);
    }

    function toggleEnumOptions(prefix, isInitialLoad = false) {
        const typeSelect = document.getElementById(prefix + '_type');
        const enumOptions = document.getElementById(prefix + '_enum_options');
        const enumWarning = document.getElementById('enumWarning');
        const autoIncrementWarning = document.getElementById(prefix === 'add' ? 'autoIncrementWarning' : 'editAutoIncrementWarning');
        
        if (!typeSelect || !enumOptions) return;
        
        // Auto increment types
        const autoIncrementTypes = ['increments', 'bigincrements', 'smallincrements', 'tinyincrements'];
        
        // Handle auto increment warning
        if (autoIncrementWarning) {
            if (autoIncrementTypes.includes(typeSelect.value)) {
                autoIncrementWarning.style.display = 'block';
            } else {
                autoIncrementWarning.style.display = 'none';
            }
        }
        
        // Handle enum options
        const isOptionType = typeSelect.value === 'enum' || typeSelect.value === 'select' || typeSelect.value === 'radio' || typeSelect.value === 'checkbox';
        const hasVisibleOptions = prefix === 'edit' && isInitialLoad && enumOptions.style.display === 'block';
        
        if (isOptionType || hasVisibleOptions) {
            enumOptions.style.display = 'block';
            
            if (enumWarning && prefix === 'add') {
                enumWarning.style.display = 'block';
            }
            
            const existingInputs = enumOptions.querySelectorAll('input[name="options[values][]"]');
            if (existingInputs.length === 0) {
                addEnumOption(prefix);
                addEnumOption(prefix);
            }
        } else {
            enumOptions.style.display = 'none';
            
            if (enumWarning && prefix === 'add') {
                enumWarning.style.display = 'none';
            }
        }
    }

    function addEnumOption(prefix) {
        const container = document.getElementById(prefix + '_enum_values');
        if (!container) return;
        
        const div = document.createElement('div');
        div.className = 'input-group mb-2';
        div.innerHTML = `
            <input type="text" class="form-control" name="options[values][]" placeholder="Pilihan baru">
            <button type="button" class="btn btn-outline-danger" onclick="removeEnumOption(this)">
                <i class="fas fa-times"></i>
            </button>
        `;
        container.appendChild(div);
        
        const newInput = div.querySelector('input');
        if (newInput) newInput.focus();
    }

    function removeEnumOption(button) {
        const inputGroup = button.closest('.input-group');
        const container = button.closest('[id$="_enum_values"]');
        
        if (inputGroup && container) {
            const remainingInputs = container.querySelectorAll('.input-group');
            if (remainingInputs.length > 1) {
                inputGroup.remove();
            } else {
                alert('Minimal harus ada 1 pilihan enum');
            }
        }
    }

    function deleteColumn(columnId) {
        if (!columnId) {
            alert('ID kolom tidak valid');
            return;
        }
        
        if (!confirm('Yakin ingin menghapus kolom ini? Data di kolom akan hilang permanen!')) {
            return;
        }
        
        const form = document.createElement('form');
        form.method = 'POST';
        form.action = '/settings/table-columns/' + columnId;
        form.style.display = 'none';
        
        const csrfToken = document.querySelector('meta[name="csrf-token"]');
        if (csrfToken) {
            const csrfInput = document.createElement('input');
            csrfInput.type = 'hidden';
            csrfInput.name = '_token';
            csrfInput.value = csrfToken.getAttribute('content');
            form.appendChild(csrfInput);
        }
        
        const methodInput = document.createElement('input');
        methodInput.type = 'hidden';
        methodInput.name = '_method';
        methodInput.value = 'DELETE';
        form.appendChild(methodInput);
        
        document.body.appendChild(form);
        form.submit();
    }

    document.addEventListener('DOMContentLoaded', function() {
        window.onclick = function(event) {
            const modals = ['addColumnModal', 'editColumnModal'];
            modals.forEach(modalId => {
                const modal = document.getElementById(modalId);
                if (modal && event.target === modal) {
                    closeModal(modalId);
                }
            });
        }

        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape') {
                closeAllModals();
            }
        });
        
        toggleEnumOptions('add');
        
        const addForm = document.getElementById('addColumnForm');
        const editForm = document.getElementById('editColumnForm');
        
        if (addForm) {
            addForm.onsubmit = function() {
                const btn = document.getElementById('addSubmitBtn');
                if (btn) {
                    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menyimpan...';
                    btn.disabled = true;
                }
            }
        }
        
        if (editForm) {
            editForm.onsubmit = function() {
                const btn = document.getElementById('editSubmitBtn');
                if (btn) {
                    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Mengupdate...';
                    btn.disabled = true;
                }
            }
        }
    });
</script>

@endsection