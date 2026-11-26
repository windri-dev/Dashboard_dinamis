@extends('layouts.app')

@section('title', $dynamicTable->name)

@section('styles')
    @include('partials.table._styles')
@endsection

@section('content')
<div class="container-fluid">
    {{-- Page Header & Breadcrumbs --}}
    @include('partials.table._headers')
    
    {{-- Search & Dynamic Filters --}}
    @include('partials.table._filters')
    
    <div class="row">
        <div class="col-12">
            <div class="roles-table">
                {{-- Bulk Actions Panel --}}
                @include('partials.table._bulk_actions')

                {{-- Table Body (Headers & Rows) --}}
                @include('partials.table._body')

                {{-- Pagination & Footer Info --}}
                @include('partials.table._pagination')
            </div>
        </div>
    </div>
</div>

{{-- Modals --}}
@if($isSuperAdmin || ($tablePermissions['create'] ?? false))
    @include('partials.table._add_modal')
    @include('partials.table._generate_modal')
@endif

@if($isSuperAdmin || ($tablePermissions['update'] ?? false))
    @include('partials.table._edit_modal')
@endif

@include('partials.table._image_modal')

{{-- Alert System --}}
@include('partials.table._alerts')

@endsection

@push('scripts')
    @include('partials.table._scripts')
@endpush