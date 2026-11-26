@php
    $isTogel = ($dynamicTable->options['display_format'] ?? '') === 'togel' || 
               stripos($dynamicTable->name, 'togel') !== false || 
               stripos($dynamicTable->table_name, 'togel') !== false;
@endphp

<div class="row mb-4">
    <div class="col-12">
        <div class="roles-header">
            <div>
                <h1 class="page-title">{{ $dynamicTable->name }}</h1>
                @if($dynamicTable->description)
                    <p class="text-muted">{{ $dynamicTable->description }}</p>
                @endif
            </div>
            <div class="btn" style="display: flex; justify-content: flex-end; gap: 10px;">
                @if($isSuperAdmin || ($tablePermissions['create'] ?? false))
                    <button type="button" class="btn btn-primary" onclick="openAddModal()">
                        <i class="fas fa-plus"></i> Tambah Data
                    </button>
                    @if($data->count() > 0)
                        <button type="button" class="btn btn-info" onclick="openGenerateModal()">
                            <i class="fas fa-magic"></i> Generate Sample
                        </button>
                    @endif
                @endif
                <a href="{{ route('dashboard.index') }}" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Kembali
                </a>
            </div>
        </div>
    </div>
</div>
