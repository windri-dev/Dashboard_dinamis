<!-- Edit Data Modal -->
@if($isSuperAdmin || ($tablePermissions['update'] ?? false))
<div id="editDataModal" class="custom-modal" style="display: none;">
    <div class="custom-modal-overlay" onclick="closeEditModal()"></div>
    <div class="custom-modal-container">
        <div class="custom-modal-content">
            <form method="POST" id="editForm" action="/dashboard/table/{{ $dynamicTable->id }}/0" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <div class="custom-modal-header">
                    <h3 class="custom-modal-title">
                        <i class="fas fa-edit"></i>
                        Edit Data - {{ $dynamicTable->name }}
                    </h3>
                    <button type="button" class="custom-modal-close" onclick="closeEditModal()">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                <div class="custom-modal-body">
                    <div class="form-grid">
                        @foreach($dynamicTable->activeColumns as $column)
                            {{-- Skip system columns --}}
                            @if(!in_array($column->column_name, ['id', 'created_at', 'updated_at']))
                            <div class="form-group {{ $column->type == 'text' ? 'form-group-full' : 'form-group-half' }}">
                                <label for="edit_{{ $column->column_name }}" class="form-label">
                                    {{ $column->name }}
                                    @if($column->is_required)
                                        <span class="required-mark">*</span>
                                    @endif
                                </label>
                                
                                @if($column->type == 'boolean')
                                    <select name="{{ $column->column_name }}" 
                                           id="edit_{{ $column->column_name }}" 
                                           class="custom-select {{ $column->is_required ? 'required' : '' }}"
                                           {{ $column->is_required ? 'required' : '' }}>
                                        <option value="">-- Pilih --</option>
                                        <option value="1">Ya</option>
                                        <option value="0">Tidak</option>
                                    </select>
                                    
                                @elseif($column->type == 'enum' || $column->type == 'select' || $column->type == 'radio' || $column->type == 'checkbox' || (!empty($column->options['values']) && is_array($column->options['values'])))
                                    <select name="{{ $column->column_name }}" 
                                           id="edit_{{ $column->column_name }}" 
                                           class="custom-select {{ $column->is_required ? 'required' : '' }}"
                                           {{ $column->is_required ? 'required' : '' }}>
                                        <option value="">-- Pilih {{ $column->name }} --</option>
                                        @if(isset($column->options['values']))
                                            @foreach($column->options['values'] as $value)
                                                <option value="{{ $value }}">{{ $value }}</option>
                                            @endforeach
                                        @endif
                                    </select>
                                    
                                @elseif($column->type == 'text')
                                    <textarea name="{{ $column->column_name }}" 
                                           id="edit_{{ $column->column_name }}" 
                                           class="custom-textarea {{ $column->is_required ? 'required' : '' }}" 
                                           rows="4" 
                                           placeholder="Masukkan {{ strtolower($column->name) }}..."
                                           {{ $column->is_required ? 'required' : '' }}></textarea>
                                           
                                @elseif($column->type == 'integer')
                                    <input type="number" 
                                        name="{{ $column->column_name }}" 
                                        id="edit_{{ $column->column_name }}" 
                                        class="custom-input {{ $column->is_required ? 'required' : '' }}"
                                        placeholder="Masukkan {{ strtolower($column->name) }}..."
                                        {{ $column->is_required ? 'required' : '' }}>
                                        
                                @elseif($column->type == 'decimal')
                                    <input type="number" 
                                        name="{{ $column->column_name }}" 
                                        id="edit_{{ $column->column_name }}" 
                                        class="custom-input {{ $column->is_required ? 'required' : '' }}"
                                        step="0.01"
                                        placeholder="Masukkan {{ strtolower($column->name) }}..."
                                        {{ $column->is_required ? 'required' : '' }}>
                                        
                                @elseif($column->type == 'date')
                                    <input type="date" 
                                        name="{{ $column->column_name }}" 
                                        id="edit_{{ $column->column_name }}" 
                                        class="custom-input {{ $column->is_required ? 'required' : '' }}"
                                        {{ $column->is_required ? 'required' : '' }}>
                                        
                                @elseif($column->type == 'time')
                                    <input type="time" 
                                        name="{{ $column->column_name }}" 
                                        id="edit_{{ $column->column_name }}" 
                                        class="custom-input {{ $column->is_required ? 'required' : '' }}"
                                        {{ $column->is_required ? 'required' : '' }}>
                                        
                                @elseif($column->type == 'datetime')
                                    <input type="datetime-local" 
                                        name="{{ $column->column_name }}" 
                                        id="edit_{{ $column->column_name }}" 
                                        class="custom-input {{ $column->is_required ? 'required' : '' }}"
                                        {{ $column->is_required ? 'required' : '' }}>
                                        
                                @elseif($column->type == 'file')
                                    <input type="file" 
                                        name="{{ $column->column_name }}" 
                                        id="edit_{{ $column->column_name }}" 
                                        class="custom-file-input {{ $column->is_required ? 'required' : '' }}"
                                        @if(isset($column->options['allowed_types']) && !empty($column->options['allowed_types']))
                                            accept="{{ implode(',', array_map(fn($type) => '.' . $type, $column->options['allowed_types'])) }}"
                                        @endif>
                                    <div class="file-help">
                                        @if(isset($column->options['allowed_types']) && !empty($column->options['allowed_types']))
                                            File yang diizinkan: {{ implode(', ', $column->options['allowed_types']) }}
                                        @else
                                            Semua tipe file diizinkan (kecuali file executable untuk keamanan)
                                        @endif
                                        @if(isset($column->options['max_file_size']))
                                            (Maksimal {{ $column->options['max_file_size'] }}MB)
                                        @else
                                            (Maksimal 50MB)
                                        @endif
                                    </div>
                                        
                                @elseif($column->type == 'image')
                                    <input type="file" 
                                        name="{{ $column->column_name }}" 
                                        id="edit_{{ $column->column_name }}" 
                                        class="custom-file-input {{ $column->is_required ? 'required' : '' }}"
                                        accept="image/*">
                                    <div class="file-help">
                                        File gambar yang diizinkan: JPG, JPEG, PNG, GIF, WebP
                                        @if(isset($column->options['max_file_size']))
                                            (Maksimal {{ $column->options['max_file_size'] }}MB)
                                        @else
                                            (Maksimal 5MB)
                                        @endif
                                    </div>
                                        
                                @else
                                    <input type="text" 
                                        name="{{ $column->column_name }}" 
                                        id="edit_{{ $column->column_name }}" 
                                        class="custom-input {{ $column->is_required ? 'required' : '' }}"
                                        placeholder="Masukkan {{ strtolower($column->name) }}..."
                                        @if(isset($column->options['max_length']))
                                            maxlength="{{ $column->options['max_length'] }}"
                                        @endif
                                        {{ $column->is_required ? 'required' : '' }}>
                                @endif
                                
                                {{-- Display validation errors --}}
                                @error($column->column_name)
                                    <div class="error-message">{{ $message }}</div>
                                @enderror
                                
                                @if(isset($column->options['help_text']))
                                    <div class="help-text">{{ $column->options['help_text'] }}</div>
                                @endif
                            </div>
                            @endif
                        @endforeach
                    </div>
                </div>
                <div class="custom-modal-footer">
                    <button type="button" class="btn-secondary" onclick="closeEditModal()">
                        <i class="fas fa-times"></i> Batal
                    </button>
                    <button type="submit" class="btn-primary" id="editSubmitBtn">
                        <i class="fas fa-save"></i> Update Data
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
