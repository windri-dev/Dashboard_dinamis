@extends('layouts.app')

@section('content')
    <div class="page-header">
        <h1>Analitik Sistem</h1>
        <div class="header-actions">
            <button class="btn btn-outline-secondary" onclick="location.reload()">
                <i class="fas fa-sync-alt me-2"></i>Refresh Data
            </button>
        </div>
    </div>

    <!-- Section: API & System Metrics -->
    <section class="section-summary">
        <div class="section-header">
            <h2 class="section-title">Metrik Real-time (API & System)</h2>
        </div>
        <div class="dashboard-cards">
            <div class="card">
                <div class="card-header">
                    <div class="card-title">Total API Requests</div>
                    <div class="card-icon"><i class="fas fa-exchange-alt"></i></div>
                </div>
                <div class="card-value">{{ number_format($apiStats['total_requests']) }}</div>
                <div class="card-info"><i class="fas fa-history"></i> Akumulasi semua akses</div>
            </div>
            <div class="card">
                <div class="card-header">
                    <div class="card-title">Success Rate</div>
                    <div class="card-icon"><i class="fas fa-check-circle text-success"></i></div>
                </div>
                <div class="card-value">{{ $apiStats['success_rate'] }}%</div>
                <div class="card-info">{{ $apiStats['total_requests'] - $apiStats['blocked_requests'] }} Berhasil</div>
            </div>
            <div class="card">
                <div class="card-header">
                    <div class="card-title">Blocked Requests</div>
                    <div class="card-icon"><i class="fas fa-shield-alt text-danger"></i></div>
                </div>
                <div class="card-value text-danger">{{ number_format($apiStats['blocked_requests']) }}</div>
                <div class="card-info"><i class="fas fa-exclamation-triangle"></i> Potensi ancaman/limit</div>
            </div>
            <div class="card">
                <div class="card-header">
                    <div class="card-title">Avg. Latency</div>
                    <div class="card-icon"><i class="fas fa-bolt text-warning"></i></div>
                </div>
                <div class="card-value">{{ $apiStats['avg_execution'] }}s</div>
                <div class="card-info"><i class="fas fa-tachometer-alt"></i> Kecepatan rata-rata</div>
            </div>
        </div>
    </section>

    <!-- Section: Charts -->
    <section class="section-analytics">
        <div class="charts-container">
            <!-- Traffic Trend Chart -->
            <div class="chart-wrapper">
                <div class="chart-header">
                    <h3>Tren Trafik API (7 Hari Terakhir)</h3>
                </div>
                <div class="chart-canvas">
                    <canvas id="apiTrafficChart"></canvas>
                </div>
            </div>

            <!-- Dynamic Table Growth Chart -->
            <div class="chart-wrapper">
                <div class="chart-header">
                    <h3>Pertumbuhan Data per Tabel</h3>
                </div>
                <div class="chart-canvas">
                    <canvas id="tableGrowthChart"></canvas>
                </div>
            </div>
        </div>
    </section>

    <!-- Section: Recent API Logs -->
    <section class="section-projects">
        <div class="section-header">
            <h2 class="section-title">Log Akses Terbaru</h2>
        </div>
        <div class="table-wrapper">
            <table class="table">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Endpoint</th>
                        <th>Method</th>
                        <th>IP Address</th>
                        <th>Status</th>
                        <th>Latency</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentLogs as $log)
                        <tr>
                            <td>{{ $log->created_at->format('H:i:s') }} <br><small class="text-muted">{{ $log->created_at->format('d M Y') }}</small></td>
                            <td>
                                <span class="badge bg-info text-dark">{{ $log->apiEndpoint->name ?? 'Unknown' }}</span>
                                <br><small style="font-size: 10px;">{{ $log->request_uri }}</small>
                            </td>
                            <td><strong>{{ $log->request_method }}</strong></td>
                            <td>{{ $log->ip_address }}</td>
                            <td>
                                @if($log->access_granted)
                                    <span class="status status-active">200 OK</span>
                                @else
                                    <span class="status status-pending">{{ $log->response_status }} {{ $log->block_reason }}</span>
                                @endif
                            </td>
                            <td>{{ $log->execution_time }}s</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center">Belum ada log akses.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    @push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Traffic Chart
            const trafficCtx = document.getElementById('apiTrafficChart').getContext('2d');
            new Chart(trafficCtx, {
                type: 'line',
                data: {
                    labels: {!! json_encode($trafficData->pluck('date')) !!},
                    datasets: [{
                        label: 'API Requests',
                        data: {!! json_encode($trafficData->pluck('count')) !!},
                        borderColor: '#4361ee',
                        backgroundColor: 'rgba(67, 97, 238, 0.1)',
                        tension: 0.4,
                        fill: true
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        y: { beginAtZero: true, grid: { borderDash: [5, 5] } },
                        x: { grid: { display: false } }
                    }
                }
            });

            // Table Growth Chart
            const tableCtx = document.getElementById('tableGrowthChart').getContext('2d');
            new Chart(tableCtx, {
                type: 'bar',
                data: {
                    labels: {!! json_encode(collect($tableGrowth)->pluck('name')) !!},
                    datasets: [{
                        label: 'Total Records',
                        data: {!! json_encode(collect($tableGrowth)->pluck('count')) !!},
                        backgroundColor: '#4cc9f0',
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: { legend: { display: false } },
                    scales: {
                        y: { beginAtZero: true },
                        x: { grid: { display: false } }
                    }
                }
            });
        });
    </script>
    @endpush
@endsection
