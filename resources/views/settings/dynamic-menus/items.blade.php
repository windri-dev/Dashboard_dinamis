@extends('layouts.app')

@section('title', 'Kelola Menu Items - ' . ($dynamicMenu->name ?? 'Dynamic Menu'))

@section('styles')
{{-- CSS styling moved to stylie.css for better performance --}}
@endsection

@section('content')
    {{-- Alert Container --}}
    <div id="alertContainer" class="alert-container">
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
                    <h1 class="card-title mb-0" id="pageTitle">
                        <i class="fa fa-database" aria-hidden="true"></i>
                        Kelola Menu : {{ $dynamicMenu->name }}
                    </h1>
                    <p class="mb-0 text-muted" id="pageDescription">Tambah, edit, atau hapus menu dropdown</p>
                </div>
            </div>
            <div class="content-body dynamic-menu" id="contentArea">
                <div class="btn" style="display: flex; justify-content: flex-end; gap: 10px;">
                    <button class="btn btn-primary" onclick="openSubmenuModal({{ $dynamicMenu->id }})">
                        <i class="fas fa-plus"></i> Tambah Sub Menu 
                    </button>
        
                    <a href="{{ route('settings.dynamic-menus.index') }}" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Kembali
                    </a>
                </div>
        
                <div class="table-wrapper">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>Nama Menu</th>
                                <th>Icon</th>
                                <th>Kategori</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($dynamicMenu->items as $item)
                                <tr>
                                    <td><strong>{{ $item->name }}</strong></td>
                                    <td><i class="{{ $item->icon }}"></i> {{ $item->icon }}</td>
                                    <td>
                                        <span class="badge 
                                            {{ $item->link_type === 'table' ? 'badge-primary' : 
                                            ($item->link_type === 'route' ? 'badge-success' : 'badge-info') }}">
                                            {{ $item->link_type === 'table' ? 'Menu Utama' : ucfirst($item->link_type) }}
                                        </span>
                                    </td>
        
                                    <td>
                                        <span class="badge badge-{{ $item->is_active ? 'success' : 'danger' }}">
                                            {{ $item->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </span>
                                    </td>
                                    
                                    <td>
                                        <button class="btn btn-sm btn-primary" onclick='openEditSubmenuModal(@json($item))'>
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <form action="{{ route('settings.dynamic-menu-items.destroy', $item->id) }}" method="POST" style="display:inline;">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-danger" onclick="return confirm('Yakin hapus menu ini?')">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    

    {{-- Modal Create/Edit Sub Menu --}}
    <div id="submenuModal" class="modal" style="display: none; z-index: 9999; position: fixed; top: 0px; left: 0px; width: 100%; height: 100%; background-color: rgba(0, 0, 0, 0.5);">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="submenuModalTitle">
                    <i class="fas fa-plus"></i> Tambah Sub Menu
                </h5>
                <button type="button" class="close" onclick="closeModal('submenuModal')">&times;</button>
            </div>
            <form id="submenuForm" method="POST" action="{{ route('settings.dynamic-menu-items.store') }}">
                @csrf
                <div id="submenuMethodField"></div>

                {{-- Dynamic Menu ID --}}
                <input type="hidden" name="dynamic_menu_id" value="{{ $dynamicMenu->id ?? 1 }}">
                <input type="hidden" id="submenuParentId" name="parent_id">
                <input type="hidden" id="submenuId" name="id">

                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="submenuName" class="form-label">
                                    Nama Sub Menu <span class="text-danger">*</span>
                                </label>
                                <input type="text" class="form-control" id="submenuName" name="name" required 
                                    placeholder="Contoh: Kelola Pengguna" maxlength="50">
                                <small class="text-muted">Maksimal 50 karakter</small>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="submenuIcon" class="form-label">
                                    Icon Font Awesome <span class="text-danger">*</span>
                                </label>
                                <input type="text" class="form-control" id="submenuIcon" name="icon" required 
                                    placeholder="fas fa-users" value="fas fa-link">
                                <small class="text-muted">Contoh: fas fa-users, fas fa-chart-bar</small>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="submenuLinkType" class="form-label">
                            Tipe Link <span class="text-danger">*</span>
                        </label>
                        <select class="form-control" id="submenuLinkType" name="link_type" required onchange="toggleSubmenuInputs()">
                            <option value="">Pilih Tipe Link</option>
                            <option value="table">Tabel Dinamis</option>
                            <option value="route">Route Laravel</option>
                            <option value="url">URL Eksternal</option>
                        </select>
                    </div>

                    {{-- Input untuk Tabel Dinamis --}}
                    <div class="form-group" id="submenuTableGroup">
                        <label for="submenuTableSelect" class="form-label">
                            Pilih Tabel <span class="text-danger">*</span>
                        </label>
                        <select class="form-control" id="submenuTableSelect" name="link_value">
                            <option value="">Pilih Tabel</option>
                            @foreach($tables as $table)
                                <option value="{{ $table->id }}">{{ $table->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Input untuk Route Laravel --}}
                    <div class="form-group" id="submenuRouteGroup" style="display: none;">
                        <label for="submenuRouteInput" class="form-label">
                            Nama Route <span class="text-danger">*</span>
                        </label>
                        <input type="text" class="form-control" id="submenuRouteInput" name="link_value_route" 
                            placeholder="dashboard.analytics">
                        <small class="text-muted">Contoh: dashboard.index, reports.monthly</small>
                    </div>

                    {{-- Input untuk URL Eksternal --}}
                    <div class="form-group" id="submenuUrlGroup" style="display: none;">
                        <label for="submenuUrlInput" class="form-label">
                            URL Eksternal <span class="text-danger">*</span>
                        </label>
                        <input type="url" class="form-control" id="submenuUrlInput" name="link_value_url" 
                            placeholder="https://example.com">
                        <small class="text-muted">URL lengkap dengan http:// atau https://</small>
                    </div>

                    <div class="row">
                        <div class="col-md-8">
                            <div class="form-group">
                                <label for="submenuPermissionKey" class="form-label">
                                    Permission Key 
                                    <span class="auto-fill-badge">
                                        <i class="fas fa-magic"></i> Auto-Fill
                                    </span>
                                </label>
                                <div class="input-group">
                                    <input type="text" class="form-control" id="submenuPermissionKey" name="permission_key" 
                                        placeholder="ex: kelola_pengguna" maxlength="50">
                                    <div class="input-group-append">
                                        <button type="button" class="btn btn-outline-secondary" id="clearPermissionBtn" 
                                                onclick="clearPermissionKey()" title="Clear permission key">
                                            <i class="fas fa-times"></i>
                                        </button>
                                        <button type="button" class="btn btn-outline-primary" id="refreshPermissionBtn" 
                                                onclick="refreshPermissionKey()" title="Generate ulang dari nama">
                                            <i class="fas fa-sync-alt"></i>
                                        </button>
                                    </div>
                                </div>
                                <small class="text-muted">
                                    <i class="fas fa-magic text-primary"></i> 
                                    Otomatis terisi dari nama submenu. Kosongkan jika semua user bisa akses.
                                </small>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="submenuOrder" class="form-label">
                                    Urutan <span class="text-danger">*</span>
                                </label>
                                <input type="number" class="form-control" id="submenuOrder" name="order" 
                                    value="0" min="0" required>
                            </div>
                        </div>
                    </div>

                    {{-- Checkbox untuk Edit Mode dengan hidden input untuk handle unchecked state --}}
                    <div class="form-group" id="submenuActiveGroup" style="display: none;">
                        <input type="hidden" name="is_active" value="0">
                        <div style="display: flex; align-items: center; gap: 15px;">
                            <label for="submenuIsActive" style="font-weight: 700; text-transform: uppercase; margin-bottom: 0; cursor: pointer;">
                                Sub Menu Aktif
                            </label>
                            <input type="checkbox" id="submenuIsActive" name="is_active" value="1" style="width: 18px; height: 18px; cursor: pointer;">
                        </div>
                    </div>

                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('submenuModal')">
                        Batal
                    </button>
                    <button type="submit" class="btn btn-primary" id="submenuSubmitBtn">
                        <i class="fas fa-save"></i> Simpan Sub Menu
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal Create/Edit Menu Utama --}}
    <div id="tableModal" class="modal" style="display: none; z-index: 9999; position: fixed; top: 0px; left: 0px; width: 100%; height: 100%; background-color: rgba(0, 0, 0, 0.5);">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="tableModalTitle">
                    <i class="fas fa-plus"></i> Tambah Menu Baru
                </h5>
                <button type="button" class="close" onclick="closeModal('tableModal')">&times;</button>
            </div>
            <form id="tableForm" method="POST" action="{{ route('settings.dynamic-menu-items.store') }}">
                @csrf
                <div id="methodField"></div>

                {{-- Dynamic Menu ID --}}
                <input type="hidden" name="dynamic_menu_id" value="{{ $dynamicMenu->id ?? 1 }}">
                <input type="hidden" id="menuId" name="id">

                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="menuName" class="form-label">
                                    Nama Menu <span class="text-danger">*</span>
                                </label>
                                <input type="text" class="form-control" id="menuName" name="name" required 
                                    placeholder="Contoh: Master Data" maxlength="50">
                                <small class="text-muted">Maksimal 50 karakter</small>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="menuIcon" class="form-label">
                                    Icon Font Awesome <span class="text-danger">*</span>
                                </label>
                                <input type="text" class="form-control" id="menuIcon" name="icon" required
                                    placeholder="fas fa-link" value="fas fa-link">
                                <small class="text-muted">Contoh: fas fa-database, fas fa-cog</small>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="linkType" class="form-label">
                            Tipe Link <span class="text-danger">*</span>
                        </label>
                        <select class="form-control" name="link_type" id="linkType" required>
                            <option value="">Pilih Tipe Link</option>
                            <option value="table">Table</option>
                            <option value="route">Route</option>
                            <option value="url">URL</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="linkValue" class="form-label">
                            Nilai Link <span class="text-danger">*</span>
                        </label>
                        <input type="text" class="form-control" id="linkValue" name="link_value" 
                            placeholder="contoh : dashboard" required>
                        <small class="text-muted">Sesuaikan dengan tipe link yang dipilih</small>
                    </div>

                    <div class="row">
                        <div class="col-md-8">
                            <div class="form-group">
                                <label for="permissionKey" class="form-label">Permission Key</label>
                                <input type="text" class="form-control" id="permissionKey" name="permission_key" 
                                    placeholder="ex: menu.manage">
                                <small class="text-muted">Kosongkan jika semua user bisa akses</small>
                            </div>
                        </div>

                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="menuOrder" class="form-label">
                            Urutan <span class="text-danger">*</span>
                        </label>
                        <input type="number" class="form-control" id="menuOrder" name="order" 
                            value="0" min="0" required>
                    </div>

                    {{-- Checkbox untuk menu utama dengan hidden input untuk handle unchecked state --}}
                    <div class="form-group" id="menuActiveGroup" style="display: none;">
                        <input type="hidden" name="is_active" value="0">
                        <div class="form-check d-flex align-items-center justify-content-between">
                            <label class="form-check-label mb-0" for="menuIsActive" style="font-weight: 500;">
                                Menu Aktif
                            </label>
                            <input class="form-check-input" type="checkbox" id="menuIsActive" name="is_active" value="1" checked>
                        </div>
                    </div>

                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('tableModal')">
                        Batal
                    </button>
                    <button type="submit" class="btn btn-primary" id="submitBtn">
                        <i class="fas fa-save"></i> Simpan Menu
                    </button>
                </div>
            </form>
        </div>
    </div>

<script>
    // ===== FUNGSI UNTUK MODAL =====
    
    function closeAllModals() {
        const modals = ['submenuModal', 'tableModal'];
        modals.forEach(modalId => {
            const modal = document.getElementById(modalId);
            if (modal) modal.style.display = 'none';
        });
    }

    // ===== FUNGSI UNTUK SUBMENU =====

    /**
     * Buka modal untuk tambah submenu
     */
    function openSubmenuModal(parentId) {
        closeAllModals();
        document.getElementById('submenuForm').reset();
        document.getElementById('submenuModalTitle').textContent = 'Tambah Sub Menu';
        document.getElementById('submenuSubmitBtn').innerHTML = '<i class="fas fa-save"></i> Simpan Sub Menu';
        document.getElementById('submenuForm').action = '{{ route("settings.dynamic-menu-items.store") }}';
        document.getElementById('submenuMethodField').innerHTML = '';
        document.getElementById('submenuParentId').value = parentId;
        document.getElementById('submenuId').value = '';
        document.getElementById('submenuActiveGroup').style.display = 'none';
        document.getElementById('submenuName').value = '';
        document.getElementById('submenuIcon').value = 'fas fa-link';
        document.getElementById('submenuLinkType').value = 'table';
        document.getElementById('submenuPermissionKey').value = '';
        document.getElementById('submenuOrder').value = '0';
        
        // Reset placeholder untuk permission key
        document.getElementById('submenuPermissionKey').setAttribute('placeholder', 'ex: kelola_pengguna');
        document.getElementById('submenuPermissionKey').classList.remove('permission-key-preview', 'permission-key-auto-fill');
        hidePreviewText(document.getElementById('submenuPermissionKey'));
        
        toggleSubmenuInputs();
        document.getElementById('submenuModal').style.display = 'block';
        
        // Trigger event untuk reset auto-fill flag
        document.dispatchEvent(new Event('modalOpened'));
        
        // Setup auto-fill setelah modal terbuka
        setupSubmenuAutoFill();
    }

    /**
     * Buka modal untuk edit submenu
     */
    function openEditSubmenuModal(submenu) {
        document.getElementById('submenuModalTitle').textContent = 'Edit Sub Menu';
        document.getElementById('submenuSubmitBtn').innerHTML = '<i class="fas fa-save"></i> Update Sub Menu';
        document.getElementById('submenuForm').action = `/settings/dynamic-menu-items/${submenu.id}`;
        document.getElementById('submenuMethodField').innerHTML = '<input type="hidden" name="_method" value="PUT">';
        document.getElementById('submenuId').value = submenu.id;
        document.getElementById('submenuParentId').value = submenu.parent_id;
        document.getElementById('submenuName').value = submenu.name || '';
        document.getElementById('submenuIcon').value = submenu.icon || 'fas fa-link';
        document.getElementById('submenuLinkType').value = submenu.link_type || 'table';
        document.getElementById('submenuPermissionKey').value = submenu.permission_key || '';
        document.getElementById('submenuOrder').value = submenu.order || 0;
        document.getElementById('submenuActiveGroup').style.display = 'block';
        document.getElementById('submenuIsActive').checked = !!submenu.is_active;
        toggleSubmenuInputs();
        
        setTimeout(() => {
            switch(submenu.link_type) {
                case 'table':
                    document.getElementById('submenuTableSelect').value = submenu.link_value || '';
                    break;
                case 'route':
                    document.getElementById('submenuRouteInput').value = submenu.link_value || '';
                    break;
                case 'url':
                    document.getElementById('submenuUrlInput').value = submenu.link_value || '';
                    break;
            }
        }, 100);
        
        document.getElementById('submenuModal').style.display = 'block';
    }

    /**
     * Hapus submenu
     */
    function deleteSubmenu(submenuId) {
        if (confirm('Yakin ingin menghapus submenu ini?')) {
            const csrfToken = document.querySelector('meta[name="csrf-token"]');
            const token = csrfToken ? csrfToken.getAttribute('content') : '';
            
            fetch(`{{ route('settings.dynamic-menu-items.destroy', '') }}/${submenuId}`, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': token,
                    'Accept': 'application/json',
                    'Content-Type': 'application/json'
                }
            })
            .then(response => {
                if (!response.ok) throw new Error('Network response was not ok');
                return response.json();
            })
            .then(data => {
                location.reload();
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Terjadi kesalahan saat menghapus submenu');
            });
        }
    }

    /**
     * Toggle input fields berdasarkan tipe link submenu
     */
    function toggleSubmenuInputs() {
        const linkType = document.getElementById('submenuLinkType').value;
        const tableGroup = document.getElementById('submenuTableGroup');
        const routeGroup = document.getElementById('submenuRouteGroup');
        const urlGroup = document.getElementById('submenuUrlGroup');

        tableGroup.style.display = 'none';
        routeGroup.style.display = 'none';
        urlGroup.style.display = 'none';

        document.getElementById('submenuTableSelect').removeAttribute('name');
        document.getElementById('submenuRouteInput').removeAttribute('name');
        document.getElementById('submenuUrlInput').removeAttribute('name');

        switch(linkType) {
            case 'table':
                tableGroup.style.display = 'block';
                document.getElementById('submenuTableSelect').setAttribute('name', 'link_value');
                break;
            case 'route':
                routeGroup.style.display = 'block';
                document.getElementById('submenuRouteInput').setAttribute('name', 'link_value');
                break;
            case 'url':
                urlGroup.style.display = 'block';
                document.getElementById('submenuUrlInput').setAttribute('name', 'link_value');
                break;
        }
    }

    // ===== FUNGSI UMUM =====

    /**
     * Tutup modal
     */
    function closeModal(modalId) {
        const modal = document.getElementById(modalId);
        if (modal) modal.style.display = 'none';
        
        const form = modalId === 'submenuModal' ? 
            document.getElementById('submenuForm') : 
            document.getElementById('tableForm');
        
        if (form) {
            form.querySelectorAll('.form-control').forEach(input => {
                input.classList.remove('is-invalid');
            });
            form.querySelectorAll('.invalid-feedback').forEach(feedback => {
                feedback.remove();
            });
        }
    }

    /**
     * Tutup modal ketika klik di luar modal
     */
    window.onclick = function(event) {
        const submenuModal = document.getElementById('submenuModal');
        const tableModal = document.getElementById('tableModal');
        
        if (event.target === submenuModal) {
            submenuModal.style.display = 'none';
        }
        if (event.target === tableModal) {
            tableModal.style.display = 'none';
        }
    }

    /**
     * Tutup modal dengan tombol Escape
     */
    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape') {
            closeModal('submenuModal');
            closeModal('tableModal');
        }
    });

    /**
     * Validasi form submenu sebelum submit
     */
    document.getElementById('submenuForm').addEventListener('submit', function(e) {
        const linkType = document.getElementById('submenuLinkType').value;
        let linkValue = '';

        switch(linkType) {
            case 'table':
                linkValue = document.getElementById('submenuTableSelect').value;
                break;
            case 'route':
                linkValue = document.getElementById('submenuRouteInput').value;
                break;
            case 'url':
                const urlInput = document.getElementById('submenuUrlInput');
                linkValue = urlInput.value;
                // Auto-replace http:// to https://
                if (linkValue.trim().startsWith('http://')) {
                    urlInput.value = linkValue.replace(/^http:\/\//i, 'https://');
                }
                linkValue = urlInput.value;
                break;
        }

        if (!linkValue.trim()) {
            e.preventDefault();
            alert('Silakan pilih/isi nilai untuk tipe link yang dipilih.');
            return false;
        }

        const submitBtn = document.getElementById('submenuSubmitBtn');
        const originalHtml = submitBtn.innerHTML;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menyimpan...';
        submitBtn.disabled = true;

        setTimeout(() => {
            submitBtn.innerHTML = originalHtml;
            submitBtn.disabled = false;
        }, 5000);
    });

    /**
     * Validasi form menu utama sebelum submit
     */
    document.getElementById('tableForm').addEventListener('submit', function(e) {
        const submitBtn = document.getElementById('submitBtn');
        const originalHtml = submitBtn.innerHTML;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Menyimpan...';
        submitBtn.disabled = true;
        
        setTimeout(() => {
            submitBtn.innerHTML = originalHtml;
            submitBtn.disabled = false;
        }, 5000);
    });

    /**
     * Validasi real-time untuk nama menu dan auto-fill permission key
     */
    function setupInputValidation() {
        const menuNameInput = document.getElementById('menuName');
        const submenuNameInput = document.getElementById('submenuName');
        
        [menuNameInput, submenuNameInput].forEach(input => {
            if (input) {
                input.addEventListener('input', function() {
                    if (this.value.length > 50) {
                        this.classList.add('is-invalid');
                        let feedback = this.parentNode.querySelector('.invalid-feedback');
                        if (!feedback) {
                            feedback = document.createElement('div');
                            feedback.className = 'invalid-feedback';
                            this.parentNode.appendChild(feedback);
                        }
                        feedback.textContent = 'Nama menu maksimal 50 karakter';
                    } else {
                        this.classList.remove('is-invalid');
                        const feedback = this.parentNode.querySelector('.invalid-feedback');
                        if (feedback) feedback.remove();
                    }
                });
            }
        });
    }

    /**
     * Setup auto-fill permission key untuk submenu
     */
    function setupSubmenuAutoFill() {
        const submenuNameInput = document.getElementById('submenuName');
        const submenuPermissionKeyInput = document.getElementById('submenuPermissionKey');
        
        if (submenuNameInput && submenuPermissionKeyInput) {
            let isAutoFilled = false; // Flag untuk melacak apakah field diisi otomatis
            
            // Auto-fill permission key saat blur (user selesai mengetik)
            submenuNameInput.addEventListener('blur', function() {
                // Hanya auto-fill jika permission key masih kosong atau sudah di-auto-fill sebelumnya
                if ((!submenuPermissionKeyInput.value.trim() || isAutoFilled) && this.value.trim()) {
                    const permissionKey = generatePermissionKey(this.value);
                    submenuPermissionKeyInput.value = permissionKey;
                    isAutoFilled = true; // Set flag bahwa field ini diisi otomatis
                    
                    // Tambahkan visual feedback bahwa field sudah diisi otomatis
                    submenuPermissionKeyInput.classList.add('permission-key-auto-fill');
                    
                    // Tampilkan notifikasi kecil
                    showAutoFillNotification('Permission key terisi otomatis: ' + permissionKey);
                    
                    setTimeout(() => {
                        submenuPermissionKeyInput.classList.remove('permission-key-auto-fill');
                    }, 3000);
                }
            });
            
            // Real-time preview dan reset saat mengetik
            submenuNameInput.addEventListener('input', function() {
                if (this.value.trim()) {
                    const previewKey = generatePermissionKey(this.value);
                    
                    // Jika field permission key kosong atau sudah di-auto-fill, update preview
                    if (!submenuPermissionKeyInput.value.trim() || isAutoFilled) {
                        submenuPermissionKeyInput.setAttribute('placeholder', `Preview: ${previewKey}`);
                        submenuPermissionKeyInput.classList.add('permission-key-preview');
                        showPreviewText(submenuPermissionKeyInput, `Preview: ${previewKey}`);
                        
                        // Reset auto-fill jika user menghapus nama dan ketik ulang
                        if (isAutoFilled) {
                            submenuPermissionKeyInput.value = '';
                            isAutoFilled = false;
                        }
                    }
                } else {
                    // Jika nama dihapus, reset permission key juga (jika auto-filled)
                    if (isAutoFilled) {
                        submenuPermissionKeyInput.value = '';
                        isAutoFilled = false;
                    }
                    
                    submenuPermissionKeyInput.setAttribute('placeholder', 'ex: kelola_pengguna');
                    submenuPermissionKeyInput.classList.remove('permission-key-preview');
                    hidePreviewText(submenuPermissionKeyInput);
                }
            });
            
            // Handle manual editing pada permission key
            submenuPermissionKeyInput.addEventListener('input', function() {
                if (this.value.trim()) {
                    isAutoFilled = false; // User sedang edit manual, bukan auto-fill lagi
                    this.classList.remove('permission-key-preview');
                    hidePreviewText(this);
                }
            });
            
            // Reset placeholder saat user mulai fokus di permission key
            submenuPermissionKeyInput.addEventListener('focus', function() {
                if (!this.value.trim()) {
                    this.setAttribute('placeholder', 'ex: kelola_pengguna');
                    this.classList.remove('permission-key-preview');
                    hidePreviewText(this);
                }
            });
            
            // Reset flag saat form dibuka ulang
            document.addEventListener('modalOpened', function() {
                isAutoFilled = false;
            });
        }
    }

    /**
     * Generate permission key dari nama menu
     */
    function generatePermissionKey(name) {
        return name
            .toLowerCase()
            .replace(/[^a-z0-9\s]/g, '') // Hapus karakter khusus
            .replace(/\s+/g, '_')         // Ganti spasi dengan underscore
            .replace(/^_+|_+$/g, '')      // Hapus underscore di awal/akhir
            .substring(0, 50);            // Batasi panjang maksimal
    }

    /**
     * Tampilkan notifikasi auto-fill
     */
    function showAutoFillNotification(message, type = 'success') {
        const notification = document.createElement('div');
        const iconClass = type === 'info' ? 'fas fa-info-circle' : 'fas fa-magic';
        const alertClass = type === 'info' ? 'alert-info' : 'alert-success';
        
        notification.className = `alert ${alertClass} alert-dismissible fade show`;
        notification.style.cssText = 'position: fixed; top: 80px; right: 20px; z-index: 9999; max-width: 350px; font-size: 12px; box-shadow: 0 4px 6px rgba(0,0,0,0.1);';
        notification.innerHTML = `
            <i class="${iconClass}"></i> ${message}
            <button type="button" class="btn-close" aria-label="Close" style="font-size: 10px;"></button>
        `;
        
        document.body.appendChild(notification);
        
        // Auto remove after 4 seconds
        setTimeout(() => {
            if (notification.parentNode) {
                notification.remove();
            }
        }, 4000);
        
        // Manual close
        notification.querySelector('.btn-close').addEventListener('click', () => {
            notification.remove();
        });
    }

    /**
     * Tampilkan preview text
     */
    function showPreviewText(input, text) {
        hidePreviewText(input); // Remove existing preview
        const preview = document.createElement('div');
        preview.className = 'permission-preview-text';
        preview.textContent = text;
        input.parentNode.appendChild(preview);
    }

    /**
     * Sembunyikan preview text
     */
    function hidePreviewText(input) {
        const existing = input.parentNode.querySelector('.permission-preview-text');
        if (existing) {
            existing.remove();
        }
    }

    /**
     * Clear permission key field
     */
    function clearPermissionKey() {
        const permissionInput = document.getElementById('submenuPermissionKey');
        permissionInput.value = '';
        permissionInput.setAttribute('placeholder', 'ex: kelola_pengguna');
        permissionInput.classList.remove('permission-key-preview', 'permission-key-auto-fill');
        hidePreviewText(permissionInput);
        
        // Reset auto-fill flag by triggering modal opened event
        document.dispatchEvent(new Event('modalOpened'));
        
        // Show notification
        showAutoFillNotification('Permission key berhasil dihapus', 'info');
    }

    /**
     * Refresh permission key from current name
     */
    function refreshPermissionKey() {
        const nameInput = document.getElementById('submenuName');
        const permissionInput = document.getElementById('submenuPermissionKey');
        
        if (nameInput.value.trim()) {
            const newKey = generatePermissionKey(nameInput.value);
            permissionInput.value = newKey;
            
            // Visual feedback
            permissionInput.classList.add('permission-key-auto-fill');
            setTimeout(() => {
                permissionInput.classList.remove('permission-key-auto-fill');
            }, 3000);
            
            showAutoFillNotification('Permission key di-generate ulang: ' + newKey);
        } else {
            alert('Silakan isi nama submenu terlebih dahulu');
        }
    }

    // ===== INISIALISASI =====
    
    document.addEventListener('DOMContentLoaded', function() {
        toggleSubmenuInputs();
        setupInputValidation();
        setupSubmenuAutoFill();  // Tambahkan inisialisasi auto-fill
    });
</script>
    
@endsection