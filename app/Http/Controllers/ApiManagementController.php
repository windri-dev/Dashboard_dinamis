<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreApiEndpointRequest;
use App\Models\Action;
use App\Models\ApiEndpoint;
use App\Models\DynamicTable;
use App\Models\Permission;
use App\Services\ApiEndpointService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class ApiManagementController extends Controller
{
    protected $apiService;

    public function __construct(ApiEndpointService $apiService)
    {
        $this->apiService = $apiService;
    }

    public function index(Request $request)
    {
        $query = ApiEndpoint::with(['permission.menu', 'permission.action']);

        if ($request->filled('search')) {
            $search = $request->get('search');
            $query->where(function ($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                    ->orWhere('endpoint', 'LIKE', "%{$search}%")
                    ->orWhere('table_name', 'LIKE', "%{$search}%");
            });
        }

        $apiEndpoints = $query->orderBy('table_name')->orderBy('created_at', 'desc')->paginate(20);
        $groupedApis = $apiEndpoints->getCollection()->groupBy('table_name');

        $stats = [
            'total' => ApiEndpoint::count(),
            'active' => ApiEndpoint::where('is_active', true)->count(),
            'tables' => ApiEndpoint::distinct()->whereNotNull('table_name')->count('table_name'),
        ];

        return view('settings.api.index', compact('apiEndpoints', 'groupedApis', 'stats'));
    }

    public function create()
    {
        $dynamicTables = DynamicTable::active()->get();
        $permissions = Permission::with(['menu', 'action'])->get();
        $actions = Action::all();

        return view('settings.api.create', compact('dynamicTables', 'permissions', 'actions'));
    }

    public function store(StoreApiEndpointRequest $request)
    {
        try {
            $this->apiService->saveEndpoint($request->validated());

            return redirect()->route('settings.api.index')->with('success', 'API endpoint berhasil dibuat!');
        } catch (\Exception $e) {
            return back()->withInput()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function edit(ApiEndpoint $apiEndpoint)
    {
        $dynamicTables = DynamicTable::active()->get();
        $permissions = Permission::with(['menu', 'action'])->get();
        $actions = Action::all();

        return view('settings.api.edit', compact('apiEndpoint', 'dynamicTables', 'permissions', 'actions'));
    }

    public function update(StoreApiEndpointRequest $request, ApiEndpoint $apiEndpoint)
    {
        try {
            $this->apiService->saveEndpoint($request->validated(), $apiEndpoint);

            return redirect()->route('settings.api.index')->with('success', 'API endpoint berhasil diperbarui!');
        } catch (\Exception $e) {
            return back()->withInput()->withErrors(['error' => $e->getMessage()]);
        }
    }

    public function destroy(ApiEndpoint $apiEndpoint)
    {
        try {
            $apiEndpoint->delete();

            return redirect()->route('settings.api.index')->with('success', 'API endpoint berhasil dihapus!');
        } catch (\Exception $e) {
            Log::error('ApiManagementController destroy error: ' . $e->getMessage());

            return redirect()->route('settings.api.index')->with('error', 'Gagal menghapus API endpoint. Data mungkin sedang digunakan!');
        }
    }

    public function show(ApiEndpoint $apiEndpoint)
    {
        $apiEndpoint->load(['permission.menu', 'permission.action', 'accessLogs' => fn($q) => $q->latest()->limit(100)]);

        return view('settings.api.show', compact('apiEndpoint'));
    }

    public function toggleStatus(ApiEndpoint $apiEndpoint)
    {
        try {
            $apiEndpoint->update(['is_active' => !$apiEndpoint->is_active]);

            return back()->with('success', 'Status API berhasil diubah!');
        } catch (\Exception $e) {
            Log::error('ApiManagementController toggleStatus error: ' . $e->getMessage());

            return back()->with('error', 'Gagal mengubah status API endpoint!');
        }
    }

    public function generateForTable(Request $request)
    {
        $validated = $request->validate([
            'table_id' => 'required|exists:dynamic_tables,id',
            'permission_id' => 'nullable|exists:permissions,id',
            'use_ip_restriction' => 'boolean',
            'ip_whitelist' => 'nullable|string',
            'use_rate_limit' => 'boolean',
            'rate_limit_max' => 'required_if:use_rate_limit,1|nullable|integer',
            'rate_limit_period' => 'required_if:use_rate_limit,1|nullable|integer',
        ]);

        $table = DynamicTable::findOrFail($validated['table_id']);

        $defaults = array_intersect_key($validated, array_flip([
            'permission_id',
            'use_ip_restriction',
            'ip_whitelist',
            'use_rate_limit',
            'rate_limit_max',
            'rate_limit_period',
        ]));

        $created = $this->apiService->generateCrudForTable($table, $defaults);

        return redirect()->route('settings.api.index')
            ->with('success', "Berhasil membuat {$created} API endpoint untuk tabel {$table->table_name}!");
    }

    public function getColumns($tableName = null)
    {
        if (!$tableName) {
            return response()->json(['success' => false, 'columns' => []]);
        }

        return response()->json(['success' => true, 'columns' => Schema::getColumnListing($tableName)]);
    }

    public function preview(Request $request)
    {
        $tableName = $request->get('table_name');
        $allowedColumns = $request->get('allowed_columns', []);
        $pSettings = $request->get('pagination_settings', []);

        if (!$tableName || !Schema::hasTable($tableName)) {
            return response()->json(['success' => false, 'message' => 'Tabel tidak ditemukan']);
        }

        try {
            $query = DB::table($tableName);

            // Apply column projection
            if (!empty($allowedColumns)) {
                $availableColumns = Schema::getColumnListing($tableName);
                $validColumns = array_intersect($allowedColumns, $availableColumns);
                if (!empty($validColumns)) {
                    $query->select($validColumns);
                }
            }

            // Get sample data
            $data = $query->limit(5)->get();

            $response = [
                'success' => true,
                'data' => $data,
            ];

            // Handle metadata preview
            if (isset($pSettings['enabled']) && ($pSettings['enabled'] == 'true' || $pSettings['enabled'] == '1')) {
                $allowedFields = $pSettings['fields'] ?? [];
                $metaData = [
                    'current_page' => 1,
                    'last_page' => 10,
                    'per_page' => 15,
                    'total' => 150,
                    'next_page_url' => url('/api/example?page=2'),
                    'prev_page_url' => null,
                ];

                if (!empty($allowedFields)) {
                    $response['meta'] = array_intersect_key($metaData, array_flip($allowedFields));
                } else {
                    $response['meta'] = $metaData;
                }
            }

            return response()->json($response);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()]);
        }
    }
}
