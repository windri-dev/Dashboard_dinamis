@extends('layouts.app')

@section('content')
    <section class="#" id="update-dynamic-menu">
        <div class="container-fluid">
            @if (session('success'))
                <div class="alert success-alert">
                    {{ session('success') }}
                </div>
            @endif
            
            @if (session('error'))
                <div class="alert alert-danger">
                    {{ session('error') }}
                </div>
            @endif
            
            <div class="roles-header">
                <h1 class="d-flex align-items-center gap-2">
                    <i class="fas fa-edit text-success"></i> Edit Menu
                </h1>
                <a href="/settings/dynamic-menus" class="btn btn-secondary d-flex align-items-center gap-2">
                    <i class="fas fa-arrow-left"></i> Kembali
                </a>
            </div>

            <div class="row">
                <div class="col-lg-8">
                    <div class="card card-modern">
                        <div class="card-header bg-light border-bottom border-light-subtle">
                            <h4 class="mb-0" style="color:#2d3748; font-weight:600;"><i class="fas fa-edit text-success me-2"></i>Edit Menu Dinamis</h4>
                        </div>
                        <div class="container-create p-4">
                            <form method="POST" action="{{ route('settings.dynamic-menus.update', $dynamicMenu->id) }}" class="form-container">
                                @csrf
                                @method('PUT')
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label for="name" class="form-label fw-600" style="color:#2d3748;">Nama Menu <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control form-control-modern @error('name') is-invalid @enderror" 
                                                id="name" name="name" value="{{ old('name', $dynamicMenu->name) }}" placeholder="Contoh: Dashboard" required>
                                            @error('name')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label for="icon" class="form-label fw-600" style="color:#2d3748;">Icon (Font Awesome) <span class="text-danger">*</span></label>
                                            <input type="text" class="form-control form-control-modern @error('icon') is-invalid @enderror" 
                                                    id="icon" name="icon" value="{{ old('icon', $dynamicMenu->icon) }}" required 
                                                    placeholder="fas fa-chart-bar" readonly>
                                            <small class="text-muted d-block mt-2">Gunakan icon picker di bawah untuk memilih icon</small>
                                            @error('icon')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label for="category" class="form-label fw-600" style="color:#2d3748;">Kategori <span class="text-danger">*</span></label>
                                            <select class="form-control form-control-modern @error('category') is-invalid @enderror" id="category" name="category" required>
                                                <option value="">Pilih Kategori</option>
                                                <option value="main" {{ old('category', $dynamicMenu->category) === 'main' ? 'selected' : '' }}>Menu Utama</option>
                                                <option value="settings" {{ old('category', $dynamicMenu->category) === 'settings' ? 'selected' : '' }}>Pengaturan</option>
                                            </select>
                                            @error('category')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                    
                                    <div class="col-md-6">
                                        <div class="form-group mb-3">
                                            <label for="order" class="form-label fw-600" style="color:#2d3748;">Urutan <span class="text-danger">*</span></label>
                                            <input type="number" class="form-control form-control-modern @error('order') is-invalid @enderror" 
                                                    id="order" name="order" value="{{ old('order', $dynamicMenu->order) }}" min="0" required>
                                            <small class="text-muted d-block mt-2">Urutan tampil di sidebar (0 = pertama)</small>
                                            @error('order')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-12">
                                        <div class="form-group mb-3">
                                            <label for="permission_key" class="form-label fw-600" style="color:#2d3748;">Permission Key</label>
                                            <input type="text" class="form-control form-control-modern @error('permission_key') is-invalid @enderror" 
                                                id="permission_key" name="permission_key" value="{{ old('permission_key', $dynamicMenu->permission_key) }}" 
                                                placeholder="Otomatis dari nama menu" readonly style="background-color:#f8f9fa;">
                                            <small class="text-muted d-block mt-2">Otomatis diisi dari nama menu untuk kontrol akses.</small>
                                            @error('permission_key')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="form-group mb-4">
                                    <div class="d-flex align-items-center gap-2">
                                        <input type="hidden" name="is_active" value="0">
                                        <input type="checkbox" id="is_active" name="is_active" value="1" class="form-check-input" style="width:18px; height:18px; cursor:pointer;"
                                            {{ old('is_active', $dynamicMenu->is_active) ? 'checked' : '' }}>
                                        <label class="form-check-label fw-600" for="is_active" style="color:#2d3748; cursor:pointer;">Aktifkan Menu Dinamis</label>
                                    </div>
                                </div>
                                
                                <div class="button-group d-flex gap-2 mt-4 pt-3 border-top border-light">
                                    <button class="btn btn-success d-flex align-items-center gap-2 px-4" type="submit" style="font-weight:500; box-shadow:0 2px 6px rgba(76,175,80,0.15); transition:all 200ms;">
                                        <i class="fas fa-check"></i> Simpan Perubahan
                                    </button>
                                    <a href="{{ route('settings.dynamic-menus.index') }}" class="btn btn-outline-secondary d-flex align-items-center gap-2 px-4" style="font-weight:500;">
                                        <i class="fas fa-times"></i> Batal
                                    </a>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-4">
                    <div class="card card-modern" style="border:1px solid #e9ecef;">
                        <div class="card-header bg-light border-bottom border-light-subtle py-3">
                            <h6 class="m-0 font-weight-600 text-info"><i class="fas fa-eye me-2"></i>Preview Icon</h6>
                        </div>
                        <div class="card-body text-center p-4">
                            <div class="icon-preview mb-4" style="height:140px; display:flex; align-items:center; justify-content:center; background:#f8f9fa; border-radius:12px; border:2px solid #e9ecef;">
                                <i id="icon-preview" class="fas fa-circle fa-5x" style="color:#4CAF50; transition:all 300ms cubic-bezier(.2,.9,.2,1);"></i>
                            </div>
                            <p class="text-muted small mb-2">Icon yang dipilih</p>
                            <div class="mt-3 p-3 bg-light rounded-3" style="border:1px solid #e9ecef;">
                                <code id="icon-class-display" style="color:#495057; font-size:0.85rem; word-break:break-all;">fas fa-circle</code>
                            </div>
                        </div>
                    </div>
                    
                    <div class="card card-modern mt-4" style="border:1px solid #e9ecef;">
                        <div class="card-header bg-light border-bottom border-light-subtle py-3">
                            <h6 class="m-0 font-weight-600 text-success"><i class="fas fa-lightbulb me-2"></i>Tips & Panduan</h6>
                        </div>
                        <div class="card-body p-4">
                            <ul class="list-unstyled mb-0">
                                <li class="mb-3 pb-3 border-bottom border-light-subtle">
                                    <i class="fas fa-check-circle text-success me-2" style="font-size:0.85rem;"></i>
                                    <span style="font-size:0.925rem; color:#495057;">Gunakan nama yang jelas dan deskriptif</span>
                                </li>
                                <li class="mb-3 pb-3 border-bottom border-light-subtle">
                                    <i class="fas fa-check-circle text-success me-2" style="font-size:0.85rem;"></i>
                                    <span style="font-size:0.925rem; color:#495057;">Pilih icon yang relevan dengan fungsi menu</span>
                                </li>
                                <li class="mb-3 pb-3 border-bottom border-light-subtle">
                                    <i class="fas fa-check-circle text-success me-2" style="font-size:0.85rem;"></i>
                                    <span style="font-size:0.925rem; color:#495057;">Permission key otomatis untuk kontrol akses</span>
                                </li>
                                <li>
                                    <i class="fas fa-check-circle text-success me-2" style="font-size:0.85rem;"></i>
                                    <span style="font-size:0.925rem; color:#495057;">Tambahkan sub-menu setelah menu dibuat</span>
                                </li>
                            </ul>
                        </div>
                    </div>

                    <div class="icon-picker-ref shadow-sm mt-4 border border-light-subtle rounded-3 overflow-hidden" style="background-color: #ffffff; font-family: 'Inter', sans-serif;">
                        <!-- Top Filter Bar -->
                        <div class="p-3 border-bottom border-light-subtle" style="background-color: #f8f9fa;">
                            <div class="d-flex align-items-center gap-2 mb-2" style="flex-wrap:nowrap; overflow-x:auto; scrollbar-width: none;">
                                <div class="search-wrapper" style="width: 240px; flex-shrink:0;">
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text bg-white border-end-0 text-muted" style="border-color: #dee2e6;">
                                            <i class="fas fa-search"></i>
                                        </span>
                                        <input type="text" id="search-icons" class="form-control text-dark border-start-0" placeholder="Filter icons..." style="border-color: #dee2e6; box-shadow: none; border-radius: 0 8px 8px 0; height:36px; font-size:0.92rem;">
                                    </div>
                                </div>
                                <div class="category-summary d-inline-flex align-items-center px-2 py-1 rounded" style="border: none; color: #1e7e34; font-size: 0.75rem; cursor: pointer; background:#eaf6ee; flex-shrink:0; white-space:nowrap;">
                                    <small style="color:#1e7e34;">Category:</small>&nbsp;<strong id="current-category-label" style="color:#14521a;">All</strong>
                                    <i class="fas fa-chevron-down ms-1" style="font-size: 0.64rem; color:#14521a;"></i>
                                </div>
                                <div class="style-filters d-flex gap-1" style="white-space:nowrap;">
                                    <div class="style-tag active" data-style="all">All</div>
                                    <div class="style-tag" data-style="regular">Regular</div>
                                    <div class="style-tag" data-style="rounded">Rounded</div>
                                    <div class="style-tag" data-style="sharp">Sharp</div>
                                    <div class="style-tag" data-style="outline">Outline</div>
                                </div>
                                <i class="fas fa-times ms-auto text-muted cursor-pointer hover-text-danger" id="clear-filters" style="font-size: 1.1rem; flex-shrink:0; display:none;"></i>
                            </div>
                            <!-- Category Chips Row -->
                            <div class="d-flex align-items-center gap-2 py-1 overflow-auto" id="category-chips" style="scrollbar-width: none; flex-wrap: nowrap;">
                                <div class="category-chips-scroll d-flex gap-2" style="overflow-x: auto; flex: 1; scrollbar-width: none;">
                                    <div class="nav-chip active" data-category="all">All Categories</div>
                                    <div class="nav-chip" data-category="actions">Actions</div>
                                    <div class="nav-chip" data-category="activities">Activities</div>
                                    <div class="nav-chip" data-category="android">Android</div>
                                    <div class="nav-chip" data-category="comm">Communicate</div>
                                    <div class="nav-chip" data-category="business">Business</div>
                                    <div class="nav-chip" data-category="home">Home</div>
                                    <div class="nav-chip" data-category="images">Images</div>
                                    <div class="nav-chip" data-category="maps">Maps</div>
                                    <div class="nav-chip" data-category="security">Privacy</div>
                                    <div class="nav-chip" data-category="social">Social</div>
                                    <div class="nav-chip" data-category="ui">UI Actions</div>
                                </div>
                            </div>
                        </div> <!-- Closes Top Filter Bar -->
                        
                        <!-- Main Icon Grid Area -->
                        <div class="icon-grid-scroll-area p-3" style="max-height: 350px; min-height: 300px; overflow-y: auto; background-color: #ffffff;">
                            <div class="icon-dense-grid" id="icon-grid">
                                <!-- Icons rendered by JS -->
                            </div>
                            <div id="no-icons-message" class="text-center py-5 d-none">
                                <i class="fas fa-search fa-3x text-muted mb-3 d-block"></i>
                                <p class="text-muted">No icons match your search</p>
                            </div>
                        </div>
                        
                        <!-- Footer / Pagination -->
                        <div class="p-3 border-top border-light-subtle d-flex justify-content-between align-items-center" style="background-color: #f8f9fa;">
                            <div style="font-size: 0.75rem; color: #6c757d;">
                                Displaying <span id="icon-total-count" class="text-muted">0</span> icons <span id="page-range" class="ms-2"></span>
                            </div>
                            <div class="pagination-ref d-flex gap-2" id="icon-pagination">
                                <!-- Pagination numbers will be here -->
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <style>
        /* Modern Form Controls */
        .form-control-modern {
            border: 1px solid #e0e4e8;
            border-radius: 8px;
            padding: 12px 14px;
            font-size: 0.95rem;
            transition: border-color 200ms ease, box-shadow 200ms ease, background-color 200ms ease;
            background-color: #ffffff;
            height: 44px;
        }
        .form-control-modern:focus {
            border-color: #4CAF50;
            box-shadow: 0 0 0 3px rgba(76,175,80,0.08);
            background-color: #fafbfb;
            outline: none;
        }
        .form-control-modern:hover:not(:focus) {
            border-color: #d0d4d8;
            background-color: #f8f9fa;
        }
        .form-control-modern::placeholder {
            color: #9ca3af;
        }
        .form-control-modern[readonly] {
            background-color: #f8f9fa;
            cursor: not-allowed;
            color: #6c757d;
        }
        .form-control-modern.is-invalid {
            border-color: #dc3545;
            box-shadow: 0 0 0 3px rgba(220,53,69,0.08);
        }
        
        .form-label {
            font-size: 0.925rem;
            letter-spacing: -0.2px;
            margin-bottom: 8px;
        }
        
        /* Modern Card Design */
        .card-modern {
            border: 1px solid #e9ecef;
            border-radius: 10px;
            box-shadow: 0 1px 3px rgba(16,24,40,0.04);
            transition: box-shadow 200ms ease, transform 200ms ease;
        }
        .card-modern:hover {
            box-shadow: 0 4px 12px rgba(16,24,40,0.06);
            transform: translateY(-2px);
        }
        .card-modern .card-header {
            border-radius: 9px 9px 0 0;
            padding: 1.2rem;
            background-color: #f8f9fa;
        }
        
        /* Button Styling */
        .btn-success {
            background-color: #4CAF50;
            border-color: #4CAF50;
            font-weight: 500;
            transition: all 200ms cubic-bezier(.2,.9,.2,1);
        }
        .btn-success:hover {
            background-color: #45a049;
            border-color: #45a049;
            box-shadow: 0 6px 18px rgba(76,175,80,0.14);
            transform: translateY(-2px);
        }
        .btn-success:active {
            transform: translateY(0);
            box-shadow: 0 2px 6px rgba(76,175,80,0.08);
        }
        .btn-outline-secondary {
            border: 1.5px solid #dee2e6;
            color: #6c757d;
            transition: all 200ms ease;
        }
        .btn-outline-secondary:hover {
            border-color: #adb5bd;
            color: #495057;
            box-shadow: 0 2px 6px rgba(0,0,0,0.04);
        }
        
        /* Header Section */
        .roles-header {
            margin-bottom: 2rem;
            padding-bottom: 1.5rem;
            border-bottom: 2px solid #f0f0f0;
        }
        .roles-header h1 {
            font-size: 1.75rem;
            font-weight: 600;
            color: #2d3748;
        }
        
        .style-tag {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 3px 8px;
            border-radius: 999px;
            border: 1px solid #dee2e6;
            color: #495057;
            font-size: 0.7rem;
            cursor: pointer;
            transition: transform 200ms cubic-bezier(.2,.9,.2,1), background-color 180ms, border-color 180ms, color 180ms;
            white-space: nowrap;
            background-color: #ffffff;
            box-shadow: none;
            will-change: transform, background-color;
        }
        .style-tag.active {
            border-color: #4CAF50 !important;
            color: #1b5e20 !important;
            background: rgba(76, 175, 80, 0.12) !important;
            transform: translateY(-3px);
        }
        .style-tag:hover:not(.active) {
            border-color: #ced4da;
            color: #343a40;
            transform: translateY(-3px);
        }

        .nav-chip {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 6px 10px;
            border-radius: 999px;
            border: 1px solid #e9ecef;
            color: #495057;
            font-size: 0.82rem;
            cursor: pointer;
            white-space: nowrap;
            transition: transform 200ms cubic-bezier(.2,.9,.2,1), box-shadow 180ms, background-color 180ms, border-color 180ms;
            background-color: #ffffff;
            will-change: transform, box-shadow;
        }
        .nav-chip:hover {
            border-color: #ced4da;
            color: #212529;
            transform: translateY(-3px);
            box-shadow: 0 6px 14px rgba(16,24,40,0.04);
        }
        .nav-chip.active {
            background-color: #4CAF50 !important;
            border-color: #4CAF50 !important;
            color: white !important;
            box-shadow: 0 8px 22px rgba(76,175,80,0.10);
            transform: translateY(-3px);
        }
        
        .category-chips-scroll::-webkit-scrollbar { display: none; }
        
        .icon-dense-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(48px, 1fr));
            gap: 10px;
            padding: 8px;
            background: transparent;
        }

        /* reduce space above icons to align with new compact header */
        .icon-picker-ref > .p-2 { padding-bottom: 6px; }
        
        .icon-item-ref {
            aspect-ratio: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 8px;
            cursor: pointer;
            transition: transform 200ms cubic-bezier(.2,.9,.2,1), background-color 200ms, box-shadow 200ms, opacity 220ms;
            color: #adb5bd;
            position: relative;
            background-color: transparent;
            border: none;
            padding: 6px;
            opacity: 0;
            transform: translateY(6px) scale(0.995);
        }
        .icon-item-ref i {
            font-size: 1.25rem;
            color: #adb5bd;
        }
        .icon-item-ref:hover {
            background-color: rgba(0,0,0,0.03);
            transform: translateY(-4%) scale(1.02);
            box-shadow: 0 8px 20px rgba(16,24,40,0.06);
            color: #495057;
        }
        .icon-item-ref.selected {
            background-color: #eaf6ee;
            box-shadow: 0 10px 26px rgba(76,175,80,0.10);
            border: 1px solid #d7f0d8;
            color: #1b5e20;
            transform: translateY(-3%) scale(1.03);
            opacity: 1;
        }
        .icon-item-ref::after {
            content: attr(title);
            position: absolute;
            bottom: -34px;
            left: 50%;
            transform: translateX(-50%);
            background: #ffffff;
            color: #343a40;
            padding: 6px 8px;
            font-size: 0.72rem;
            border-radius: 6px;
            box-shadow: 0 6px 18px rgba(16,24,40,0.08);
            white-space: nowrap;
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.12s ease, bottom 0.12s ease;
            border: 1px solid #e9ecef;
            z-index: 30;
        }
        .icon-item-ref:hover::after { opacity: 1; bottom: -40px; }
        .icon-item-ref.visible { opacity: 1; transform: translateY(0) scale(1); }
        
        .icon-grid-scroll-area::-webkit-scrollbar { width: 8px; height: 8px; }
        .icon-grid-scroll-area::-webkit-scrollbar-thumb { background: #e0e0e0; border-radius: 10px; }
        
        .pg-num {
            color: #6c757d;
            font-size: 0.75rem;
            cursor: pointer;
            padding: 4px 8px;
            border-radius: 6px;
            border: 1px solid transparent;
            transition: background-color 0.12s;
        }
        .pg-num:hover { background: #f1f3f5; }
        .pg-num.active {
            color: white;
            background: #4caf50;
            font-weight: 600;
            border-color: #4caf50;
        }
        .hover-text-danger:hover { color: #ff5252 !important; }
        
        /* Icon Preview Animation */
        #icon-preview {
            transition: opacity 200ms ease, transform 200ms cubic-bezier(.2,.9,.2,1);
            opacity: 1;
            transform: scale(1) rotate(0deg);
            color: #4CAF50;
        }
    </style>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const iconInput = document.getElementById('icon');
            const iconPreview = document.getElementById('icon-preview');
            const iconClassDisplay = document.getElementById('icon-class-display');
            const iconGrid = document.getElementById('icon-grid');
            const searchInput = document.getElementById('search-icons');
            const styleTags = document.querySelectorAll('.style-tag');
            const navChips = document.querySelectorAll('.nav-chip');
            const currentCatLabel = document.getElementById('current-category-label');
            const totalCountText = document.getElementById('icon-total-count');
            const noIconsMessage = document.getElementById('no-icons-message');
            const paginationContainer = document.getElementById('icon-pagination');
            const pageRangeText = document.getElementById('page-range');
            const clearFiltersBtn = document.getElementById('clear-filters');
            
            let currentPage = 1;
            const iconsPerPage = 72; // Dense grid
            
            // Expanded & Categorized Icon Data
            const iconLibrary = [
                // Actions
                { name: 'plus', class: 'fas fa-plus', category: 'actions', style: 'regular' },
                { name: 'plus-circle', class: 'fas fa-plus-circle', category: 'actions', style: 'regular' },
                { name: 'minus', class: 'fas fa-minus', category: 'actions', style: 'regular' },
                { name: 'xmark', class: 'fas fa-xmark', category: 'actions', style: 'regular' },
                { name: 'check', class: 'fas fa-check', category: 'actions', style: 'regular' },
                { name: 'play', class: 'fas fa-play', category: 'actions', style: 'regular' },
                { name: 'pause', class: 'fas fa-pause', category: 'actions', style: 'regular' },
                { name: 'stop', class: 'fas fa-stop', category: 'actions', style: 'regular' },
                { name: 'rotate', class: 'fas fa-rotate', category: 'actions', style: 'regular' },
                { name: 'trash', class: 'fas fa-trash', category: 'actions', style: 'regular' },
                { name: 'pen', class: 'fas fa-pen', category: 'actions', style: 'regular' },
                { name: 'download', class: 'fas fa-download', category: 'actions', style: 'regular' },
                { name: 'upload', class: 'fas fa-upload', category: 'actions', style: 'regular' },
                
                // Arrows (UI Actions style)
                { name: 'arrow-up', class: 'fas fa-arrow-up', category: 'ui', style: 'regular' },
                { name: 'arrow-down', class: 'fas fa-arrow-down', category: 'ui', style: 'regular' },
                { name: 'arrow-left', class: 'fas fa-arrow-left', category: 'ui', style: 'regular' },
                { name: 'arrow-right', class: 'fas fa-arrow-right', category: 'ui', style: 'regular' },
                { name: 'chevron-up', class: 'fas fa-chevron-up', category: 'ui', style: 'regular' },
                { name: 'chevron-down', class: 'fas fa-chevron-down', category: 'ui', style: 'regular' },
                
                // Business & Charts
                { name: 'chart-line', class: 'fas fa-chart-line', category: 'business', style: 'regular' },
                { name: 'chart-pie', class: 'fas fa-chart-pie', category: 'business', style: 'regular' },
                { name: 'chart-bar', class: 'fas fa-chart-bar', category: 'business', style: 'regular' },
                { name: 'briefcase', class: 'fas fa-briefcase', category: 'business', style: 'regular' },
                { name: 'building', class: 'fas fa-building', category: 'business', style: 'regular' },
                { name: 'credit-card', class: 'fas fa-credit-card', category: 'business', style: 'regular' },
                { name: 'wallet', class: 'fas fa-wallet', category: 'business', style: 'regular' },
                
                // Communicate
                { name: 'envelope', class: 'fas fa-envelope', category: 'comm', style: 'regular' },
                { name: 'phone', class: 'fas fa-phone', category: 'comm', style: 'regular' },
                { name: 'comment', class: 'fas fa-comment', category: 'comm', style: 'regular' },
                { name: 'paper-plane', class: 'fas fa-paper-plane', category: 'comm', style: 'regular' },
                
                // Images
                { name: 'camera', class: 'fas fa-camera', category: 'images', style: 'regular' },
                { name: 'video', class: 'fas fa-video', category: 'images', style: 'regular' },
                { name: 'image', class: 'fas fa-image', category: 'images', style: 'regular' },
                
                // Home
                { name: 'house', class: 'fas fa-house', category: 'home', style: 'regular' },
                { name: 'lightbulb', class: 'fas fa-lightbulb', category: 'home', style: 'regular' },
                { name: 'couch', class: 'fas fa-couch', category: 'home', style: 'regular' },
                
                // Maps
                { name: 'location-dot', class: 'fas fa-location-dot', category: 'maps', style: 'regular' },
                { name: 'globe', class: 'fas fa-globe', category: 'maps', style: 'regular' },
                { name: 'map', class: 'fas fa-map', category: 'maps', style: 'regular' },
                
                // Security
                { name: 'lock', class: 'fas fa-lock', category: 'security', style: 'regular' },
                { name: 'shield', class: 'fas fa-shield', category: 'security', style: 'regular' },
                { name: 'key', class: 'fas fa-key', category: 'security', style: 'regular' },
                
                // Social
                { name: 'user', class: 'fas fa-user', category: 'social', style: 'regular' },
                { name: 'users', class: 'fas fa-users', category: 'social', style: 'regular' },
                { name: 'star', class: 'fas fa-star', category: 'social', style: 'regular' },
                { name: 'heart', class: 'fas fa-heart', category: 'social', style: 'regular' },
                
                // Android & Brands
                { name: 'android', class: 'fab fa-android', category: 'android', style: 'regular' },
                { name: 'github', class: 'fab fa-github', category: 'social', style: 'regular' },
                { name: 'google', class: 'fab fa-google', category: 'social', style: 'regular' }
            ];

            // Replicate variations for density
            function expandLibrary() {
                const styles = ['rounded', 'sharp', 'outline'];
                const base = [...iconLibrary];
                base.forEach(icon => {
                    styles.forEach(s => {
                        iconLibrary.push({ ...icon, style: s });
                    });
                });
            }
            expandLibrary();

            function renderIcons() {
                const search = searchInput.value.toLowerCase();
                const activeStyle = document.querySelector('.style-tag.active')?.getAttribute('data-style') || 'all';
                const activeCategory = document.querySelector('.nav-chip.active')?.getAttribute('data-category') || 'all';
                
                const filtered = iconLibrary.filter(icon => {
                    const matchesSearch = icon.name.includes(search) || icon.class.includes(search);
                    const matchesStyle = activeStyle === 'all' || icon.style === activeStyle;
                    const matchesCategory = activeCategory === 'all' || icon.category === activeCategory;
                    return matchesSearch && matchesStyle && matchesCategory;
                });
                
                const totalFiltered = filtered.length;
                totalCountText.textContent = totalFiltered;
                
                const totalPages = Math.ceil(totalFiltered / iconsPerPage);
                if (currentPage > totalPages) currentPage = 1;
                
                const start = (currentPage - 1) * iconsPerPage;
                const end = start + iconsPerPage;
                const pageIcons = filtered.slice(start, end);
                
                iconGrid.innerHTML = '';
                pageIcons.forEach((icon, idx) => {
                    const div = document.createElement('div');
                    div.className = 'icon-item-ref';
                    if (iconInput.value === icon.class) div.classList.add('selected');
                    div.setAttribute('data-class', icon.class);
                    div.setAttribute('title', icon.name);
                    div.innerHTML = `<i class="${icon.class}"></i>`;

                    div.onclick = function() {
                        document.querySelectorAll('.icon-item-ref').forEach(i => i.classList.remove('selected'));
                        this.classList.add('selected');
                        iconInput.value = this.getAttribute('data-class');
                        updateIconPreview();
                    };
                    iconGrid.appendChild(div);
                    // staggered fade-in for smoothness
                    setTimeout(() => div.classList.add('visible'), idx * 18);
                });
                
                noIconsMessage.classList.toggle('d-none', pageIcons.length > 0);
                renderPagination(totalPages);
                pageRangeText.textContent = totalFiltered > 0 ? `#${start + 1}-${Math.min(end, totalFiltered)}` : '';
            }

            function renderPagination(total) {
                paginationContainer.innerHTML = '';
                if (total <= 1) return;
                
                for (let i = 1; i <= Math.min(total, 5); i++) {
                    const span = document.createElement('span');
                    span.className = `pg-num ${i === currentPage ? 'active' : ''}`;
                    span.textContent = i;
                    span.onclick = () => { currentPage = i; renderIcons(); };
                    paginationContainer.appendChild(span);
                }
                
                if (total > 5) {
                    const next = document.createElement('span');
                    next.className = 'pg-num';
                    next.innerHTML = '&gt;';
                    next.onclick = () => { if (currentPage < total) { currentPage++; renderIcons(); } };
                    paginationContainer.appendChild(next);
                }
            }

            function updateIconPreview() {
                const iconClass = iconInput.value.trim() || 'fas fa-circle';
                iconPreview.style.opacity = '0';
                iconPreview.style.transform = 'scale(0.9) rotate(-5deg)';
                setTimeout(() => {
                    iconPreview.className = iconClass + ' fa-5x';
                    iconPreview.style.opacity = '1';
                    iconPreview.style.transform = 'scale(1) rotate(0deg)';
                }, 100);
                iconClassDisplay.textContent = iconClass;
            }

            // Toggle clear button visibility based on active filters
            function toggleClearButton() {
                const hasSearch = searchInput.value.trim() !== '';
                const hasStyleFilter = document.querySelector('.style-tag.active')?.getAttribute('data-style') !== 'all';
                const hasCategoryFilter = document.querySelector('.nav-chip.active')?.getAttribute('data-category') !== 'all';
                const hasAnyFilter = hasSearch || hasStyleFilter || hasCategoryFilter;
                clearFiltersBtn.style.display = hasAnyFilter ? 'inline-block' : 'none';
            }
            
            // debounce input for smoother typing experience
            let searchTimer = null;
            searchInput.addEventListener('input', () => {
                clearTimeout(searchTimer);
                searchTimer = setTimeout(() => { currentPage = 1; renderIcons(); toggleClearButton(); }, 160);
            });
            styleTags.forEach(tag => { tag.onclick = function() { styleTags.forEach(t => t.classList.remove('active')); this.classList.add('active'); currentPage = 1; renderIcons(); toggleClearButton(); }; });
            navChips.forEach(chip => { chip.onclick = function() { navChips.forEach(c => c.classList.remove('active')); this.classList.add('active'); currentCatLabel.textContent = this.textContent || 'All'; currentPage = 1; renderIcons(); toggleClearButton(); }; });
            clearFiltersBtn.onclick = () => { searchInput.value = ''; styleTags.forEach(t => t.classList.remove('active')); styleTags[0].classList.add('active'); navChips.forEach(c => c.classList.remove('active')); if (navChips[0]) navChips[0].classList.add('active'); currentCatLabel.textContent = 'All'; currentPage = 1; renderIcons(); toggleClearButton(); };

            renderIcons();
            updateIconPreview();
            iconInput.addEventListener('input', updateIconPreview);
            
            // Name to Permission Key
            const nameInput = document.getElementById('name');
            const permissionKeyInput = document.getElementById('permission_key');
            nameInput.addEventListener('blur', function() {
                if (!permissionKeyInput.value && this.value) {
                    permissionKeyInput.value = this.value.toLowerCase().replace(/[^a-z0-9\s]/g, '').replace(/\s+/g, '_');
                }
            });
        });
    </script>
@endsection