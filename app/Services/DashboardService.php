<?php

namespace App\Services;

use App\Models\ApiAccessLog;
use App\Models\BackupMetadata;
use App\Models\DynamicTable;
use App\Models\User;

class DashboardService
{
    /**
     * Get summary statistics for dashboard
     */
    public function getSummaryStats(): array
    {
        return [
            'total_tables' => DynamicTable::active()->count(),
            'total_users' => User::count(),
            'api_requests' => ApiAccessLog::count(),
            'db_backups' => BackupMetadata::count(),
            'success_rate' => $this->calculateApiSuccessRate(),
        ];
    }

    /**
     * Get API traffic data for the last 12 months
     */
    public function getTrafficChartData(): array
    {
        $trafficData = ApiAccessLog::selectRaw('MONTH(created_at) as month, COUNT(*) as count')
            ->where('created_at', '>=', now()->subYear())
            ->groupBy('month')
            ->orderBy('month')
            ->get();

        $monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $labels = [];
        $data = [];

        $tempData = array_fill(1, 12, 0);
        foreach ($trafficData as $row) {
            $tempData[$row->month] = $row->count;
        }

        // Only include months that are relevant (last 12 months)
        // For simplicity, we can just return all 12 months in order
        foreach ($monthNames as $index => $name) {
            $labels[] = $name;
            $data[] = $tempData[$index + 1];
        }

        return [
            'labels' => $labels,
            'data' => $data,
        ];
    }

    /**
     * Get user distribution by roles
     */
    public function getRoleDistribution(): array
    {
        $distribution = User::join('roles', 'users.role_id', '=', 'roles.id')
            ->selectRaw('roles.role as role_name, COUNT(*) as count')
            ->groupBy('roles.role')
            ->get();

        return [
            'labels' => $distribution->pluck('role_name')->toArray(),
            'data' => $distribution->pluck('count')->toArray(),
        ];
    }

    /**
     * Calculate API success rate percentage
     */
    public function calculateApiSuccessRate(): float
    {
        $total = ApiAccessLog::count();
        if ($total === 0) {
            return 0;
        }

        $success = ApiAccessLog::where('access_granted', true)->count();

        return round(($success / $total) * 100, 2);
    }

    /**
     * Get detailed API statistics
     */
    public function getApiStats(): array
    {
        $apiStats = [
            'total_requests' => ApiAccessLog::count(),
            'avg_execution' => round(ApiAccessLog::avg('execution_time') ?? 0, 4),
            'blocked_requests' => ApiAccessLog::where('access_granted', false)->count(),
        ];

        $apiStats['success_rate'] = $apiStats['total_requests'] > 0
            ? round((($apiStats['total_requests'] - $apiStats['blocked_requests']) / $apiStats['total_requests']) * 100, 2)
            : 0;

        return $apiStats;
    }

    /**
     * Get recent API logs
     */
    public function getRecentLogs(int $limit = 5)
    {
        return ApiAccessLog::with('apiEndpoint')->latest()->limit($limit)->get();
    }
}
