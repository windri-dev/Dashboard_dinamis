<div class="table-responsive">
    <table class="table {{ stripos($dynamicTable->name, 'togel') !== false || stripos($dynamicTable->table_name, 'togel') !== false ? 'table-togel' : '' }}">
        <thead class="table-dark">
            <tr>
                <th class="checkbox-cell" width="40px">
                    <input type="checkbox" id="selectAll" class="form-check-input">
                </th>
                <th width="5%">
                    @if(stripos($dynamicTable->name, 'togel') !== false || stripos($dynamicTable->table_name, 'togel') !== false)
                        Periode
                    @else
                        #
                    @endif
                </th>
                @foreach($dynamicTable->activeColumns as $column)
                    <th>{{ $column->name }}</th>
                @endforeach
                <th width="15%">Aksi</th>
            </tr>
        </thead>
        <tbody>
            @if($data->count() > 0)
                @foreach($data as $index => $row)
                    <tr>
                        <td class="checkbox-cell">
                            <input type="checkbox" class="form-check-input row-checkbox" value="{{ $row->id }}">
                        </td>
                        <td>
                            @if(stripos($dynamicTable->name, 'togel') !== false || stripos($dynamicTable->table_name, 'togel') !== false)
                                {{ $data->total() - ($data->firstItem() + $index) + 1 }}
                            @else
                                {{ $data->firstItem() + $index }}
                            @endif
                        </td>
                        @foreach($dynamicTable->activeColumns as $column)
                            <td @if((stripos($dynamicTable->name, 'togel') !== false || stripos($dynamicTable->table_name, 'togel') !== false) && 
                                (stripos($column->name, '4d') !== false || stripos($column->name, '3d') !== false || 
                                stripos($column->name, '2d') !== false || stripos($column->name, 'angka') !== false ||
                                stripos($column->name, 'number') !== false || stripos($column->name, 'result') !== false)) 
                                class="togel-number" @endif>
                                
                                @if($column->type == 'boolean')
                                    <span class="badge bg-{{ $row->{$column->column_name} ? 'success' : 'danger' }}">
                                        {{ $row->{$column->column_name} ? 'Ya' : 'Tidak' }}
                                    </span>
                                @elseif($column->type == 'date')
                                    {{ $row->{$column->column_name} ? \Carbon\Carbon::parse($row->{$column->column_name})->format('d/m/Y') : '-' }}
                                @elseif($column->type == 'datetime')
                                    {{ $row->{$column->column_name} ? \Carbon\Carbon::parse($row->{$column->column_name})->format('d/m/Y H:i') : '-' }}
                                @elseif($column->type == 'image')
                                    @if($row->{$column->column_name})
                                        <div class="image-preview-container">
                                            <img src="{{ asset('storage/uploads/images/' . $row->{$column->column_name}) }}" 
                                                alt="Image" 
                                                class="table-image-preview"
                                                onclick="showImageModal('{{ asset('storage/uploads/images/' . $row->{$column->column_name}) }}', '{{ $column->name }}')"
                                                style="cursor: pointer;">
                                            <div class="image-overlay">
                                                <i class="fas fa-expand"></i>
                                            </div>
                                        </div>
                                    @else
                                        <span class="text-muted">
                                            <i class="fas fa-image"></i> No image
                                        </span>
                                    @endif
                                @elseif($column->type == 'file')
                                    @if($row->{$column->column_name})
                                        <div class="file-preview-container">
                                            <a href="{{ asset('storage/uploads/files/' . $row->{$column->column_name}) }}" 
                                            target="_blank" 
                                            class="file-link">
                                                @php
                                                    $extension = strtolower(pathinfo($row->{$column->column_name}, PATHINFO_EXTENSION));
                                                    $iconClass = match($extension) {
                                                        'pdf' => 'file-pdf text-danger',
                                                        'doc', 'docx' => 'file-word text-primary',
                                                        'xls', 'xlsx' => 'file-excel text-success',
                                                        default => 'file-alt text-secondary'
                                                    };
                                                @endphp
                                                <i class="fas fa-{{ $iconClass }}"></i>
                                                <span class="file-name">{{ basename($row->{$column->column_name}) }}</span>
                                            </a>
                                        </div>
                                    @else
                                        <span class="text-muted"><i class="fas fa-file"></i> No file</span>
                                    @endif
                                @else
                                    {{ $row->{$column->column_name} ?? '-' }}
                                @endif
                            </td>
                        @endforeach
                        <td class="action-cell">
                            <div class="action-buttons d-flex gap-2">
                                @if($isSuperAdmin || ($tablePermissions['update'] ?? false))
                                    <button type="button" class="btn btn-sm btn-primary"
                                            onclick="openEditModal({{ $row->id }}, {{ json_encode($row, JSON_HEX_APOS | JSON_HEX_QUOT) }})">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                @endif
                                @if($isSuperAdmin || ($tablePermissions['delete'] ?? false))
                                    <form method="POST" action="{{ route('dashboard.table.destroy', [$dynamicTable->id, $row->id]) }}"
                                        class="d-inline" onsubmit="return confirm('Yakin ingin menghapus data ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforeach
            @else
                {{-- Sample Data --}}
                <tr class="table-warning bg-opacity-25">
                    <td class="checkbox-cell"><input type="checkbox" class="form-check-input" disabled></td>
                    <td>1</td>
                    @foreach($dynamicTable->activeColumns as $column)
                        <td>Sample {{ $column->name }}</td>
                    @endforeach
                    <td class="action-cell">
                        <div class="action-buttons">
                            <button class="btn btn-primary" disabled><i class="fas fa-edit"></i></button>
                            <button class="btn btn-danger" disabled><i class="fas fa-trash"></i></button>
                        </div>
                    </td>
                </tr>
                <tr>
                    <td colspan="{{ count($dynamicTable->activeColumns) + 3 }}" class="text-center py-4">
                        <div class="d-flex flex-column align-items-center">
                            <i class="fas fa-info-circle fa-2x text-warning mb-2"></i>
                            <h6 class="text-muted mb-1">Contoh tampilan data untuk tabel "{{ $dynamicTable->name }}"</h6>
                            <p class="text-muted small mb-2">Data di atas hanya contoh. Klik tombol "Tambah Data" untuk menambahkan data sesungguhnya.</p>
                            @if($isSuperAdmin || ($tablePermissions['create'] ?? false))
                                <button type="button" class="btn btn-primary btn-sm" onclick="openAddModal()">
                                    <i class="fas fa-plus"></i> Tambah Data Pertama
                                </button>
                            @endif
                        </div>
                    </td>
                </tr>
            @endif
        </tbody>
    </table>
</div>
