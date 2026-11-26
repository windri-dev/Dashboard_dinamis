@if($data->count() > 0)
    <div class="d-flex justify-content-between align-items-center mt-3">
        <div class="text-muted">
            Menampilkan {{ $data->firstItem() }} - {{ $data->lastItem() }} 
            dari {{ $data->total() }} data
        </div>
        <div>
            <div class="pagination">
                <a id="previousButton" href="{{ $data->currentPage() > 1 ? request()->fullUrlWithQuery(['page' => $data->currentPage() - 1, 'per_page' => request('per_page', $data->perPage())]) : '#' }}">
                    <button class="see" {{ $data->currentPage() <= 1 ? 'disabled' : '' }}>
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M15 6L9 12L15 18" stroke="#33363F" stroke-width="2"/>
                        </svg>
                        <span>Previous</span>
                    </button>
                </a>

                <div class="pagincenter">
                    @php
                        $currentPage = $data->currentPage();
                        $lastPage = $data->lastPage();
                        $start = max(1, $currentPage - 2);
                        $end = min($lastPage, $currentPage + 2);

                        if ($start > 1) {
                            echo '<a href="' . request()->fullUrlWithQuery(['page' => 1, 'per_page' => request('per_page', $data->perPage())]) . '">1</a>';
                            if ($start > 2) echo '<span>...</span>';
                        }

                        for ($i = $start; $i <= $end; $i++) {
                            echo '<a href="' . request()->fullUrlWithQuery(['page' => $i, 'per_page' => request('per_page', $data->perPage())]) . '" class="' . ($currentPage == $i ? 'active' : '') . '">' . $i . '</a>';
                        }

                        if ($end < $lastPage) {
                            if ($end < $lastPage - 1) echo '<span>...</span>';
                            echo '<a href="' . request()->fullUrlWithQuery(['page' => $lastPage, 'per_page' => request('per_page', $data->perPage())]) . '">' . $lastPage . '</a>';
                        }
                    @endphp
                </div>

                <a id="nextButton" href="{{ $data->currentPage() < $data->lastPage() ? request()->fullUrlWithQuery(['page' => $data->currentPage() + 1, 'per_page' => request('per_page', $data->perPage())]) : '#' }}">
                    <button class="see" {{ $data->currentPage() >= $data->lastPage() ? 'disabled' : '' }}>
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M9 6L15 12L9 18" stroke="#33363F" stroke-width="2"/>
                        </svg>
                        <span>Next</span>
                    </button>
                </a>
            </div>
        </div>
    </div>
@else
    <div class="text-center text-muted mt-3">
        <small>Tidak ada pagination karena belum ada data asli</small>
    </div>
@endif
