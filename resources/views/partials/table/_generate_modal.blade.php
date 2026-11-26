<!-- Generate Data Modal -->
@if($isSuperAdmin || ($tablePermissions['create'] ?? false))
<div id="generateDataModal" class="custom-modal" style="display: none;">
    <div class="custom-modal-overlay" onclick="closeGenerateModal()"></div>
    <div class="custom-modal-container">
        <div class="custom-modal-content">
            <form method="POST" action="{{ route('dashboard.table.generate-sample', $dynamicTable->id) }}">
                @csrf
                <div class="custom-modal-header">
                    <h3 class="custom-modal-title">
                        <i class="fas fa-magic"></i> Generate Data Dummy
                    </h3>
                    <button type="button" class="custom-modal-close" onclick="closeGenerateModal()">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div class="custom-modal-body">
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i>
                        <strong>Cara Kerja:</strong>
                        <p>Sistem akan menggunakan data pertama sebagai template untuk membuat data dummy yang serupa. Pastikan data pertama sudah sesuai dengan format yang diinginkan.</p>
                    </div>

                    <div class="form-group">
                        <label for="record_count">Jumlah Data yang Akan Dibuat:</label>
                        <input type="number" 
                               id="record_count" 
                               name="record_count" 
                               class="form-control" 
                               min="1" 
                               max="1000" 
                               value="10" 
                               required>
                        <small class="form-text text-muted">Maksimal 1000 data dalam sekali generate</small>
                    </div>

                    @if($data->count() > 0)
                        <div class="sample-preview">
                            <h5><i class="fas fa-eye"></i> Preview Data Sample:</h5>
                            <div class="table-responsive">
                                <table class="table table-sm table-bordered">
                                    <thead class="table-light">
                                        <tr>
                                            @foreach($dynamicTable->activeColumns as $column)
                                                <th>{{ $column->name }}</th>
                                            @endforeach
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @php $firstRow = $data->first(); @endphp
                                        <tr>
                                            @foreach($dynamicTable->activeColumns as $column)
                                                <td>
                                                    @if($column->type == 'boolean')
                                                        {{ $firstRow->{$column->column_name} ? 'Ya' : 'Tidak' }}
                                                    @elseif($column->type == 'date')
                                                        {{ $firstRow->{$column->column_name} ? \Carbon\Carbon::parse($firstRow->{$column->column_name})->format('d/m/Y') : '-' }}
                                                    @elseif($column->type == 'datetime')
                                                        {{ $firstRow->{$column->column_name} ? \Carbon\Carbon::parse($firstRow->{$column->column_name})->format('d/m/Y H:i') : '-' }}
                                                    @else
                                                        {{ $firstRow->{$column->column_name} ?? '-' }}
                                                    @endif
                                                </td>
                                            @endforeach
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif
                </div>
                <div class="custom-modal-footer">
                    <button type="button" class="btn-secondary" onclick="closeGenerateModal()">
                        <i class="fas fa-times"></i> Batal
                    </button>
                    <button type="submit" class="btn-primary">
                        <i class="fas fa-magic"></i> Generate Data
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
