<form method="GET" action="{{ route('dashboard.table', $dynamicTable->id) }}" class="search-form-menu" id="searchForm">
    <input type="text" id="searchInput" name="search" placeholder="Search..." value="{{ request('search') }}">
    
    @php
        $hasDateFilter = $dynamicTable->activeColumns->whereIn('type', ['date', 'datetime'])->isNotEmpty();
    @endphp

    @if($hasDateFilter)
        <input type="date" name="date_from" id="dateFromInput" value="{{ request('date_from') }}" placeholder="Dari tanggal">
        <span class="align-self-center">s/d</span>
        <input type="date" name="date_to" id="dateToInput" value="{{ request('date_to') }}" placeholder="Sampai tanggal">
    @endif

    <input type="hidden" name="per_page" value="{{ request('per_page', 15) }}">
    
    @if(request('sort'))
        <input type="hidden" name="sort" value="{{ request('sort') }}">
    @endif
    @if(request('direction'))
        <input type="hidden" name="direction" value="{{ request('direction') }}">
    @endif
</form>
