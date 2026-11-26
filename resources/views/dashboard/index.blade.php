@extends('layouts.app')

@section('content')
    <div class="page-header">
        <h1>Dashboard</h1>
        <div class="header-actions">
            <button class="btn btn-outline-secondary" onclick="location.reload()">
                <i class="fas fa-sync-alt me-2"></i>Refresh
            </button>
        </div>
    </div>
    
    <!-- Section: Kartu Ringkasan -->
    <section class="section-summary">
        <div class="section-header">
            <h2 class="section-title">Ringkasan System</h2>
        </div>
        <div class="dashboard-cards">
            <div class="card">
                <div class="card-header">
                    <div class="card-title">Total Menus</div>
                    <div class="card-icon">
                        <i class="fas fa-bars"></i>
                    </div>
                </div>
                <div class="card-value">{{ $stats['total_menus'] ?? 0 }}</div>
                <div class="card-info">
                    <i class="fas fa-chart-line"></i> Menu dinamis aktif
                </div>
            </div>
            <div class="card">
                <div class="card-header">
                    <div class="card-title">Menu Items</div>
                    <div class="card-icon">
                        <i class="fas fa-list"></i>
                    </div>
                </div>
                <div class="card-value">{{ $stats['total_items'] ?? 0 }}</div>
                <div class="card-info">
                    <i class="fas fa-arrow-up"></i> Sub menu tersedia
                </div>
            </div>
            <div class="card">
                <div class="card-header">
                    <div class="card-title">Dynamic Tables</div>
                    <div class="card-icon">
                        <i class="fas fa-table"></i>
                    </div>
                </div>
                <div class="card-value">{{ $stats['total_tables'] ?? 0 }}</div>
                <div class="card-info">
                    <i class="fas fa-database"></i> Tabel aktif
                </div>
            </div>
            <div class="card">
                <div class="card-header">
                    <div class="card-title">API Requests</div>
                    <div class="card-icon">
                        <i class="fas fa-network-wired"></i>
                    </div>
                </div>
                <div class="card-value">{{ $stats['api_requests'] ?? 0 }}</div>
                <div class="card-info">
                    <i class="fas fa-history"></i> Total log akses
                </div>
            </div>
            <div class="card">
                <div class="card-header">
                    <div class="card-title">DB Backups</div>
                    <div class="card-icon">
                        <i class="fas fa-save"></i>
                    </div>
                </div>
                <div class="card-value">{{ $stats['db_backups'] ?? 0 }}</div>
                <div class="card-info">
                    <i class="fas fa-file-archive"></i> Backup tersedia
                </div>
            </div>
            <div class="card">
                <div class="card-header">
                    <div class="card-title">Total Users</div>
                    <div class="card-icon">
                        <i class="fas fa-users"></i>
                    </div>
                </div>
                <div class="card-value">{{ $stats['total_users'] ?? 0 }}</div>
                <div class="card-info">
                    <i class="fas fa-user-check"></i> Pengguna terdaftar
                </div>
            </div>
        </div>
    </section>

    <!-- Section: Quick Actions -->
    <section class="section-actions">
        <div class="section-header">
            <h2 class="section-title">Quick Actions</h2>
        </div>
        <div class="dashboard-cards">
            <div class="card">
                <div class="card-header">
                    <div class="card-title">Menu Management</div>
                    <div class="card-icon">
                        <i class="fas fa-cogs"></i>
                    </div>
                </div>
                <div class="card-info" style="margin-top: 1rem;">
                    <a href="/settings/dynamic-menus" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Kelola Menu
                    </a>
                </div>
            </div>
            <div class="card">
                <div class="card-header">
                    <div class="card-title">User Management</div>
                    <div class="card-icon">
                        <i class="fas fa-users-cog"></i>
                    </div>
                </div>
                <div class="card-info" style="margin-top: 1rem;">
                    <a href="/settings/users" class="btn btn-secondary">
                        <i class="fas fa-user-plus"></i> Kelola User
                    </a>
                </div>
            </div>
            <div class="card">
                <div class="card-header">
                    <div class="card-title">API Management</div>
                    <div class="card-icon">
                        <i class="fas fa-code"></i>
                    </div>
                </div>
                <div class="card-info" style="margin-top: 1rem;">
                    <a href="/settings/api" class="btn btn-success">
                        <i class="fas fa-link"></i> Kelola API
                    </a>
                </div>
            </div>
            <div class="card">
                <div class="card-header">
                    <div class="card-title">Theme Settings</div>
                    <div class="card-icon">
                        <i class="fas fa-palette"></i>
                    </div>
                </div>
                <div class="card-info" style="margin-top: 1rem;">
                    <button onclick="document.getElementById('themeToggle').click()" class="btn btn-outline-primary">
                        <i class="fas fa-paint-brush"></i> Ganti Tema
                    </button>
                </div>
            </div>
        </div>
    </section>

    <!-- Section: Grafik/Analitik -->
    <section class="section-analytics">
        <div class="section-header">
            <h2 class="section-title">System Overview</h2>
        </div>
        <div class="charts-container">
            <div class="chart-wrapper">
                <div class="chart-header">
                    <h3>Aktifitas Bulanan</h3>
                    <div class="chart-actions">
                        <button class="chart-btn active">Bulan</button>
                        <button class="chart-btn">Kuartal</button>
                        <button class="chart-btn">Tahun</button>
                    </div>
                </div>
                <div class="chart-canvas">
                    <!-- Canvas untuk grafik akan dirender oleh JS -->
                    <canvas id="monthlyActivityChart"></canvas>
                    <div style="color: #666;" class="chart-placeholder">Grafik aktivitas akan muncul di sini</div>
                </div>
            </div>
            <div class="chart-wrapper">
                <div class="chart-header">
                    <h3>Distribusi Pengguna</h3>
                </div>
                <div class="chart-canvas">
                    <!-- Canvas untuk grafik pie akan dirender oleh JS -->
                    <canvas id="userDistributionChart"></canvas>
                    <div style="color: #666;" class="chart-placeholder">Grafik distribusi akan muncul di sini</div>
                </div>
            </div>
        </div>
    </section>

    <!-- Section: Aktivitas Terbaru -->
    <section class="section-projects">
        <div class="section-header">
            <h2 class="section-title">Aktivitas Sistem</h2>
        </div>
        <div class="table-wrapper">
            <div class="chart-header">
                <h3>Log Akses API Terbaru</h3>
            </div>
            <table class="table">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Endpoint</th>
                        <th>Method</th>
                        <th>IP Address</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentActivities as $log)
                        <tr>
                            <td>{{ $log->created_at->format('d M H:i') }}</td>
                            <td>{{ $log->apiEndpoint->name ?? $log->request_uri }}</td>
                            <td><span class="badge bg-secondary">{{ $log->request_method }}</span></td>
                            <td>{{ $log->ip_address }}</td>
                            <td>
                                @if($log->access_granted)
                                    <span class="status status-active">Success</span>
                                @else
                                    <span class="status status-pending">Blocked</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center">Belum ada aktivitas terekam.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
    @push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Overwrite static charts from script.js with real data
            
            // Monthly Activity Chart
            const activityCtx = document.getElementById('monthlyActivityChart');
            if (activityCtx) {
                new Chart(activityCtx.getContext('2d'), {
                    type: 'line',
                    data: {
                        labels: {!! json_encode($chartLabels) !!},
                        datasets: [{
                            label: 'Aktivitas (Requests)',
                            data: {!! json_encode($chartData) !!},
                            backgroundColor: 'rgba(54, 162, 235, 0.2)',
                            borderColor: 'rgba(54, 162, 235, 1)',
                            borderWidth: 2,
                            tension: 0.4,
                            fill: true
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false }
                        },
                        scales: {
                            y: { beginAtZero: true }
                        }
                    }
                });
                
                // Hide placeholder
                const placeholder = activityCtx.nextElementSibling;
                if (placeholder && placeholder.classList.contains('chart-placeholder')) {
                    placeholder.style.display = 'none';
                }
            }

            // User Distribution Chart
            const userCtx = document.getElementById('userDistributionChart');
            if (userCtx) {
                new Chart(userCtx.getContext('2d'), {
                    type: 'pie',
                    data: {
                        labels: {!! json_encode($roleLabels) !!},
                        datasets: [{
                            data: {!! json_encode($roleData) !!},
                            backgroundColor: [
                                'rgba(54, 162, 235, 0.7)',
                                'rgba(255, 99, 132, 0.7)',
                                'rgba(255, 206, 86, 0.7)',
                                'rgba(75, 192, 192, 0.7)',
                                'rgba(153, 102, 255, 0.7)'
                            ],
                            borderWidth: 1
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { position: 'bottom' }
                        }
                    }
                });
                
                // Hide placeholder
                const placeholder = userCtx.nextElementSibling;
                if (placeholder && placeholder.classList.contains('chart-placeholder')) {
                    placeholder.style.display = 'none';
                }
            }
        });
    </script>
    @endpush
@endsection
