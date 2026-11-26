@extends('layouts.app')

@section('content')

<main id="create-roles">
<div class="page-header">
    <h1 class="page-title">Tambah Role</h1>
    <a href="{{ route('settings.roles.index') }}" class="btn btn-secondary">
        <i class="fas fa-arrow-left"></i>
        Kembali
    </a>
</div>

@if (session('success'))
    <div class="alert alert-success">
        {{ session('success') }}
    </div>
@endif

@if ($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="card">
    <div class="card-header">
        <h3>Form Tambah Role</h3>
    </div>
    <div class="card-body">
        <form action="{{ route('settings.roles.store') }}" method="POST" id="roleForm">
            @csrf
            {{-- Input Role --}}
            <div class="form-group mb-4">
                <label for="role" class="form-label">Nama Role:</label>
                <input type="text" name="role" id="role"
                    class="form-control @error('role') is-invalid @enderror"
                    placeholder="Masukkan nama role"
                    value="{{ old('role') }}"
                    required>
                @error('role')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            {{-- Permissions Table --}}
            <div class="form-group">
                <label class="form-label">Hak Akses:</label>
                <div class="table-wrapper">
                    <table class="table permission-table">
                            <thead>
                                <tr>
                                    <th>Modul / Sub-Modul</th>
                                    @foreach($actions as $action)
                                        <th class="text-center">{{ $action->nama }}</th>
                                    @endforeach
                                    <th class="text-center">Semua</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($groupedPermissions as $menuName => $menuData)
                                    {{-- Menu Header Row --}}
                                    <tr class="menu-header">
                                        <td colspan="{{ count($actions) + 2 }}">
                                            <strong class="menu-title">{{ $menuName }}</strong>
                                        </td>
                                    </tr>
                                    
                                    {{-- Menu-level permissions (jika ada) --}}
                                    @if(count($menuData['menu_permissions']) > 0)
                                        <tr class="menu-permission">
                                            <td class="permission-name">
                                                <span class="indent">└ {{ $menuName }} (Menu)</span>
                                            </td>
                                            @foreach($actions as $action)
                                                <td class="text-center">
                                                    @php
                                                        $menuPermission = collect($menuData['menu_permissions'])
                                                            ->where('action_id', $action->id)
                                                            ->first();
                                                    @endphp
                                                    @if($menuPermission)
                                                        <div class="checkbox-wrapper">
                                                            <input class="custom-checkbox permission-checkbox"
                                                                type="checkbox"
                                                                id="perm_{{ $menuPermission->id }}"
                                                                name="permissions[]"
                                                                value="{{ $menuPermission->id }}"
                                                                data-menu="{{ $menuData['menu']->id ?? 0 }}"
                                                                data-action="{{ $action->id }}">
                                                            <label for="perm_{{ $menuPermission->id }}"></label>
                                                        </div>
                                                    @else
                                                        <span class="no-permission">-</span>
                                                    @endif
                                                </td>
                                            @endforeach
                                            <td class="text-center">
                                                <div class="checkbox-wrapper">
                                                    <input class="custom-checkbox select-menu-all"
                                                        type="checkbox"
                                                        id="select_menu_{{ $menuData['menu']->id ?? 'unknown' }}"
                                                        data-menu="{{ $menuData['menu']->id ?? 0 }}">
                                                    <label for="select_menu_{{ $menuData['menu']->id ?? 'unknown' }}"></label>
                                                </div>
                                            </td>
                                        </tr>
                                    @endif
                                    
                                    {{-- Menu-item permissions --}}
                                    @foreach($menuData['menu_items'] as $menuItemName => $menuItemData)
                                        <tr class="menu-item-permission">
                                            <td class="permission-name">
                                                <span class="indent-sub">└── {{ $menuItemName }}</span>
                                            </td>
                                            @foreach($actions as $action)
                                                <td class="text-center">
                                                    @php
                                                        $itemPermission = collect($menuItemData['permissions'])
                                                            ->where('action_id', $action->id)
                                                            ->first();
                                                    @endphp
                                                    @if($itemPermission)
                                                        <div class="checkbox-wrapper">
                                                            <input class="custom-checkbox permission-checkbox"
                                                                type="checkbox"
                                                                id="perm_{{ $itemPermission->id }}"
                                                                name="permissions[]"
                                                                value="{{ $itemPermission->id }}"
                                                                data-menu="{{ $menuData['menu']->id ?? 0 }}"
                                                                data-menu-item="{{ $menuItemData['menu_item']->id ?? 0 }}"
                                                                data-action="{{ $action->id }}">
                                                            <label for="perm_{{ $itemPermission->id }}"></label>
                                                        </div>
                                                    @else
                                                        <span class="no-permission">-</span>
                                                    @endif
                                                </td>
                                            @endforeach
                                            <td class="text-center">
                                                <div class="checkbox-wrapper">
                                                    <input class="custom-checkbox select-item-all"
                                                        type="checkbox"
                                                        id="select_item_{{ $menuItemData['menu_item']->id ?? 'unknown' }}"
                                                        data-menu-item="{{ $menuItemData['menu_item']->id ?? 0 }}">
                                                    <label for="select_item_{{ $menuItemData['menu_item']->id ?? 'unknown' }}"></label>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr class="select-all-footer">
                                    <td><strong>Pilih Semua</strong></td>
                                    @foreach($actions as $action)
                                        <td class="text-center">
                                            <div class="checkbox-wrapper">
                                                <input class="custom-checkbox select-all-action"
                                                    type="checkbox"
                                                    id="select_all_action_{{ $action->id }}"
                                                    data-action="{{ $action->id }}">
                                                <label for="select_all_action_{{ $action->id }}"></label>
                                            </div>
                                        </td>
                                    @endforeach
                                    <td class="text-center">
                                        <div class="checkbox-wrapper">
                                            <input class="custom-checkbox"
                                                type="checkbox"
                                                id="select_all_permissions">
                                            <label for="select_all_permissions"></label>
                                        </div>
                                    </td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
            </div>
            {{-- Submit --}}
            <div class="d-flex justify-content-end gap-2 mt-4">
                <a href="{{ route('settings.roles.index') }}" class="btn btn-secondary">Batal</a>
                <button type="submit" class="btn btn-primary" id="submitBtn">
                    <i class="fas fa-save me-2"></i>
                    <span class="btn-text">Simpan</span>
                    <span class="spinner-border spinner-border-sm d-none ms-2" role="status"></span>
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
    <script src="{{ asset('js/role-permissions.js') }}"></script>
@endpush
</main>
@endsection