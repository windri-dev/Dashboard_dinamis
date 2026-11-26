<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTableDataRequest;
use App\Http\Requests\UpdateTableDataRequest;
use App\Models\ApiAccessLog;
use App\Models\DynamicTable;
use App\Services\DashboardService;
use App\Services\DataGeneratorService;
use App\Services\PermissionService;
use App\Services\TableDataService;
use App\Traits\ValidatesTableNames;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DashboardController extends Controller
{
    use ValidatesTableNames;

    protected $permissionService;

    protected $tableDataService;

    protected $dashboardService;

    protected $dataGeneratorService;

    public function __construct(
        PermissionService $permissionService,
        TableDataService $tableDataService,
        DashboardService $dashboardService,
        DataGeneratorService $dataGeneratorService
    ) {
        $this->permissionService = $permissionService;
        $this->tableDataService = $tableDataService;
        $this->dashboardService = $dashboardService;
        $this->dataGeneratorService = $dataGeneratorService;
    }

    public function index()
    {
        try {
            $user = auth()->user();
            [$userPermissions, $isSuperAdmin] = $this->permissionService->getUserPermissions($user);

            $stats = $this->dashboardService->getSummaryStats();
            $trafficData = $this->dashboardService->getTrafficChartData();
            $recentActivities = $this->dashboardService->getRecentLogs(5);
            $roleDistribution = $this->dashboardService->getRoleDistribution();

            return view('dashboard.index', [
                'stats' => $stats,
                'userPermissions' => $userPermissions,
                'isSuperAdmin' => $isSuperAdmin,
                'recentActivities' => $recentActivities,
                'chartLabels' => $trafficData['labels'],
                'chartData' => $trafficData['data'],
                'roleLabels' => $roleDistribution['labels'],
                'roleData' => $roleDistribution['data'],
            ]);

        } catch (\Exception $e) {
            Log::error('Dashboard index error: ' . $e->getMessage());

            return back()->with('error', 'Gagal memuat dashboard');
        }
    }

    public function analytics()
    {
        try {
            $user = auth()->user();
            [$userPermissions, $isSuperAdmin] = $this->permissionService->getUserPermissions($user);

            if (!$isSuperAdmin && !$this->permissionService->hasPermission('settings', 'read', $userPermissions, $isSuperAdmin)) {
                abort(403, 'Akses Terbatas.');
            }

            $apiStats = $this->dashboardService->getApiStats();

            $trafficData = ApiAccessLog::selectRaw('DATE(created_at) as date, COUNT(*) as count')
                ->where('created_at', '>=', now()->subDays(7))
                ->groupBy('date')
                ->orderBy('date')
                ->get();

            $dynamicTables = DynamicTable::active()->get();
            $tableGrowth = Cache::remember('table_growth_counts', 600, function () use ($dynamicTables) {
                $growth = [];
                foreach ($dynamicTables as $table) {
                    if ($table->tableExists()) {
                        $growth[] = [
                            'name' => $table->name,
                            'count' => DB::connection($table->getConnectionName())->table($table->table_name)->count(),
                        ];
                    }
                }

                return $growth;
            });

            $recentLogs = $this->dashboardService->getRecentLogs(10);

            return view('dashboard.analytics', compact('apiStats', 'trafficData', 'tableGrowth', 'recentLogs', 'isSuperAdmin', 'userPermissions'));

        } catch (\Exception $e) {
            Log::error('Analytics error: ' . $e->getMessage());

            return back()->with('error', 'Gagal memuat data analitik');
        }
    }

    public function showTable(Request $request, $tableId)
    {
        $dynamicTable = DynamicTable::with('activeColumns')->findOrFail($tableId);
        $user = auth()->user();
        [$userPermissions, $isSuperAdmin] = $this->permissionService->getUserPermissions($user);

        $permissionKey = $dynamicTable->permission_key ?? 'master_data';
        if (!$isSuperAdmin && !$this->permissionService->hasPermission($permissionKey, 'read', $userPermissions, $isSuperAdmin)) {
            abort(403, 'Akses Terbatas.');
        }

        if (!$dynamicTable->tableExists()) {
            return redirect()->route('dashboard.index')->with('error', 'Tabel database tidak ditemukan');
        }

        // VALIDATE TABLE NAME for SQL injection prevention
        try {
            $validatedTableName = $this->validateTableName($dynamicTable->table_name);
        } catch (\InvalidArgumentException $e) {
            Log::error('Invalid table name: ' . $e->getMessage());

            return redirect()->route('dashboard.index')->with('error', 'Tabel tidak valid');
        }

        $tablePermissions = [
            'create' => $isSuperAdmin || $this->permissionService->hasPermission($permissionKey, 'create', $userPermissions, $isSuperAdmin),
            'update' => $isSuperAdmin || $this->permissionService->hasPermission($permissionKey, 'edit', $userPermissions, $isSuperAdmin),
            'delete' => $isSuperAdmin || $this->permissionService->hasPermission($permissionKey, 'delete', $userPermissions, $isSuperAdmin),
        ];

        $query = DB::connection($dynamicTable->getConnectionName())->table($validatedTableName);

        // Search & Filtering with validated columns
        if ($request->filled('search')) {
            $search = $request->search;
            $searchableColumns = $dynamicTable->activeColumns
                ->where('is_searchable', true)
                ->pluck('column_name')
                ->toArray();

            if (!empty($searchableColumns)) {
                // VALIDATE COLUMNS to prevent SQL injection
                $validatedColumns = $this->validateColumnNames($validatedTableName, $searchableColumns);

                if (!empty($validatedColumns)) {
                    $query->where(function ($q) use ($validatedColumns, $search) {
                        foreach ($validatedColumns as $col) {
                            $q->orWhere($col, 'LIKE', "%{$search}%");
                        }
                    });
                }
            }
        }

        // Sorting with validation
        $sort = $request->get('sort', 'id');
        $direction = in_array($request->get('direction'), ['asc', 'desc'])
            ? $request->get('direction')
            : 'desc';

        // Validate sort column
        try {
            $validatedSortColumn = $this->validateColumnName($validatedTableName, $sort);
            $query->orderBy($validatedSortColumn, $direction);
        } catch (\InvalidArgumentException $e) {
            // Fallback to ID if invalid column
            $query->orderBy('id', 'desc');
        }

        $data = $query->paginate($request->get('per_page', 15));

        return view('dashboard.table', compact('dynamicTable', 'data', 'userPermissions', 'isSuperAdmin', 'tablePermissions', 'permissionKey'));
    }

    public function storeTableData(StoreTableDataRequest $request, $tableId)
    {
        $dynamicTable = DynamicTable::findOrFail($tableId);
        $user = auth()->user();
        [$userPermissions, $isSuperAdmin] = $this->permissionService->getUserPermissions($user);

        $permissionKey = $dynamicTable->permission_key ?? 'master_data';
        if (!$isSuperAdmin && !$this->permissionService->hasPermission($permissionKey, 'create', $userPermissions, $isSuperAdmin)) {
            return back()->with('error', 'Akses Terbatas.');
        }

        try {
            $this->tableDataService->store($dynamicTable, $request->validated(), $request);

            return back()->with('success', 'Data berhasil ditambahkan');
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal: ' . $e->getMessage());
        }
    }

    public function updateTableData(UpdateTableDataRequest $request, $tableId, $id)
    {
        $dynamicTable = DynamicTable::findOrFail($tableId);
        $user = auth()->user();
        [$userPermissions, $isSuperAdmin] = $this->permissionService->getUserPermissions($user);

        $permissionKey = $dynamicTable->permission_key ?? 'master_data';
        if (!$isSuperAdmin && !$this->permissionService->hasPermission($permissionKey, 'edit', $userPermissions, $isSuperAdmin)) {
            return back()->with('error', 'Akses Terbatas.');
        }

        try {
            $this->tableDataService->update($dynamicTable, $id, $request->validated(), $request);

            return back()->with('success', 'Data berhasil diperbarui');
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal: ' . $e->getMessage());
        }
    }

    public function destroyTableData($tableId, $id)
    {
        $dynamicTable = DynamicTable::findOrFail($tableId);
        $user = auth()->user();
        [$userPermissions, $isSuperAdmin] = $this->permissionService->getUserPermissions($user);

        $permissionKey = $dynamicTable->permission_key ?? 'master_data';
        if (!$isSuperAdmin && !$this->permissionService->hasPermission($permissionKey, 'delete', $userPermissions, $isSuperAdmin)) {
            return back()->with('error', 'Akses Terbatas.');
        }

        try {
            $this->tableDataService->delete($dynamicTable, $id);

            return back()->with('success', 'Data berhasil dihapus');
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal: ' . $e->getMessage());
        }
    }

    public function bulkDeleteTableData(Request $request, $tableId)
    {
        $dynamicTable = DynamicTable::findOrFail($tableId);
        $user = auth()->user();
        [$userPermissions, $isSuperAdmin] = $this->permissionService->getUserPermissions($user);

        $permissionKey = $dynamicTable->permission_key ?? 'master_data';
        if (!$isSuperAdmin && !$this->permissionService->hasPermission($permissionKey, 'delete', $userPermissions, $isSuperAdmin)) {
            return back()->with('error', 'Akses Terbatas.');
        }

        $request->validate(['ids' => 'required|array']);

        try {
            $this->tableDataService->bulkDelete($dynamicTable, $request->ids);

            return back()->with('success', 'Data berhasil dihapus');
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal: ' . $e->getMessage());
        }
    }

    public function printTable($tableId)
    {
        $dynamicTable = DynamicTable::with('activeColumns')->findOrFail($tableId);
        $user = auth()->user();
        [$userPermissions, $isSuperAdmin] = $this->permissionService->getUserPermissions($user);

        $permissionKey = $dynamicTable->permission_key ?? 'master_data';
        if (!$isSuperAdmin && !$this->permissionService->hasPermission($permissionKey, 'read', $userPermissions, $isSuperAdmin)) {
            abort(403, 'Akses Terbatas.');
        }

        $data = DB::connection($dynamicTable->getConnectionName())->table($dynamicTable->table_name)->latest()->get();

        return view('dashboard.print', compact('dynamicTable', 'data'));
    }

    public function generateDataFromSample(Request $request, $tableId)
    {
        $dynamicTable = DynamicTable::with('activeColumns')->findOrFail($tableId);
        $user = auth()->user();
        [$userPermissions, $isSuperAdmin] = $this->permissionService->getUserPermissions($user);

        $permissionKey = $dynamicTable->permission_key ?? 'master_data';
        if (!$isSuperAdmin && !$this->permissionService->hasPermission($permissionKey, 'create', $userPermissions, $isSuperAdmin)) {
            return back()->with('error', 'Akses Terbatas.');
        }

        $request->validate([
            'count' => 'required|integer|min:1|max:1000',
        ]);

        try {
            $result = $this->dataGeneratorService->generateDataFromSample($dynamicTable, $request->count);

            if ($result['success']) {
                return back()->with('success', "Berhasil menjalan data dummy: {$result['generated_count']} data berhasil digenerate.");
            } else {
                return back()->with('error', 'Gagal: ' . $result['error']);
            }
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal: ' . $e->getMessage());
        }
    }
}
