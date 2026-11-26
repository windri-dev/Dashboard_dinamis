<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Traits\ApiResponse;
use App\Traits\DynamicApiTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class BaseDynamicController extends Controller
{
    use ApiResponse, DynamicApiTrait;

    protected $tableName;

    public function __construct(?string $tableName = null)
    {
        $this->tableName = $tableName;
    }

    /**
     * Check if user has permission to access this table with specific action.
     * Security: Explicit permission checking for API access.
     */
    private function checkApiAuthorization($table, $action): bool
    {
        $user = Auth::user();

        if (! $user || ! $user->role) {
            return false;
        }

        $cacheKey = "api_auth_{$user->id}_{$table}_{$action}";

        // Check cache first (1 hour TTL)
        $cached = \Illuminate\Support\Facades\Cache::get($cacheKey);
        if ($cached !== null) {
            return $cached;
        }

        try {
            // Find dynamic table
            $dynamicTable = \App\Models\DynamicTable::where('name', $table)->first();

            if (! $dynamicTable) {
                // Table doesn't exist in system, let 404 handle it
                return true;
            }

            // If table has no menu assigned, everyone authenticated can access
            if (! $dynamicTable->menu_id) {
                \Illuminate\Support\Facades\Cache::put($cacheKey, true, 3600);

                return true;
            }

            // Get menu & action
            $menu = $dynamicTable->menu;
            $actionModel = \App\Models\Action::where('slug', $action)->first();

            if (! $menu || ! $actionModel) {
                \Illuminate\Support\Facades\Cache::put($cacheKey, false, 3600);

                return false;
            }

            // Check permission in RBAC matrix
            $hasPermission = \App\Models\Permission::where('role_id', $user->role_id)
                ->where('menu_id', $menu->id)
                ->where('action_id', $actionModel->id)
                ->exists();

            // Cache result
            \Illuminate\Support\Facades\Cache::put($cacheKey, $hasPermission, 3600);

            return $hasPermission;
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request, $resourceName = null)
    {
        $apiModel = $request->attributes->get('api_endpoint_model');
        $table = $apiModel->table_name ?? $this->tableName ?? $resourceName;

        if ($errorResponse = $this->checkTableStatus($table)) {
            return $errorResponse;
        }

        // Security: Check authorization
        if (! $this->checkApiAuthorization($table, 'read')) {
            return $this->error('Forbidden: No permission to read this table', 403);
        }

        $dynamicTable = \App\Models\DynamicTable::where('table_name', $table)->first();
        $connection = $dynamicTable ? $dynamicTable->getConnectionName() : config('database.default');

        $query = DB::connection($connection)->table($table);
        $this->applyDynamicParams($query, $request, $table, $connection);

        $results = $this->paginateResponse($query, $request);

        // Standardized paginated response using Trait
        return $this->paginated($results);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request, $resourceName = null)
    {
        $apiModel = $request->attributes->get('api_endpoint_model');
        $table = $apiModel->table_name ?? $this->tableName ?? $resourceName;

        if ($errorResponse = $this->checkTableStatus($table)) {
            return $errorResponse;
        }

        // Security: Check authorization
        if (! $this->checkApiAuthorization($table, 'create')) {
            return $this->error('Forbidden: No permission to create records', 403);
        }

        $dynamicTable = \App\Models\DynamicTable::where('table_name', $table)->first();
        $connection = $dynamicTable ? $dynamicTable->getConnectionName() : config('database.default');

        // Validate data against table columns
        $rules = $this->generateValidationRules($dynamicTable);
        $validated = $request->validate($rules);

        $id = DB::connection($connection)->table($table)->insertGetId($validated);

        return $this->success(['id' => $id], 'Resource created successfully', 201);
    }

    /**
     * Generate validation rules based on table columns
     */
    private function generateValidationRules($dynamicTable)
    {
        $rules = [];
        if (! $dynamicTable) {
            return $rules;
        }

        foreach ($dynamicTable->columns as $column) {
            $rule = [];

            if (! $column->is_required) {
                $rule[] = 'nullable';
            } else {
                $rule[] = 'required';
            }

            // Type-based validation
            switch ($column->type) {
                case 'email':
                    $rule[] = 'email';
                    break;
                case 'number':
                case 'integer':
                    $rule[] = 'numeric';
                    break;
                case 'date':
                    $rule[] = 'date';
                    break;
                case 'url':
                    $rule[] = 'url';
                    break;
                case 'file':
                case 'image':
                    $rule[] = 'file';
                    break;
            }

            if ($column->unique) {
                $rule[] = 'unique:'.$dynamicTable->table_name.','.$column->column_name;
            }

            $rules[$column->column_name] = implode('|', $rule);
        }

        return $rules;
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, $id, $resourceName = null)
    {
        $apiModel = $request->attributes->get('api_endpoint_model');
        $table = $apiModel->table_name ?? $this->tableName ?? $resourceName;

        if ($errorResponse = $this->checkTableStatus($table)) {
            return $errorResponse;
        }

        $dynamicTable = \App\Models\DynamicTable::where('table_name', $table)->first();
        $connection = $dynamicTable ? $dynamicTable->getConnectionName() : config('database.default');

        $query = DB::connection($connection)->table($table)->where('id', $id);

        // Apply column projection if defined
        if ($apiModel && ! empty($apiModel->allowed_columns)) {
            $availableColumns = Schema::connection($connection)->getColumnListing($table);
            $validSelections = array_intersect($apiModel->allowed_columns, $availableColumns);
            if (! empty($validSelections)) {
                $query->select($validSelections);
            }
        }

        $item = $query->first();

        if (! $item) {
            return $this->error('Resource not found', 404);
        }

        return $this->success($item);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id, $resourceName = null)
    {
        $apiModel = $request->attributes->get('api_endpoint_model');
        $table = $apiModel->table_name ?? $this->tableName ?? $resourceName;

        if ($errorResponse = $this->checkTableStatus($table)) {
            return $errorResponse;
        }

        // Security: Check authorization
        if (! $this->checkApiAuthorization($table, 'update')) {
            return $this->error('Forbidden: No permission to update records', 403);
        }

        $data = $request->all();

        $dynamicTable = \App\Models\DynamicTable::where('table_name', $table)->first();
        $connection = $dynamicTable ? $dynamicTable->getConnectionName() : config('database.default');

        $columns = Schema::connection($connection)->getColumnListing($table);
        $filtered = array_intersect_key($data, array_flip($columns));

        DB::connection($connection)->table($table)->where('id', $id)->update($filtered);

        return $this->success(null, 'Resource updated successfully');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, $id, $resourceName = null)
    {
        $apiModel = $request->attributes->get('api_endpoint_model');
        $table = $apiModel->table_name ?? $this->tableName ?? $resourceName;

        if ($errorResponse = $this->checkTableStatus($table)) {
            return $errorResponse;
        }

        // Security: Check authorization
        if (! $this->checkApiAuthorization($table, 'delete')) {
            return $this->error('Forbidden: No permission to delete records', 403);
        }

        $dynamicTable = \App\Models\DynamicTable::where('table_name', $table)->first();
        $connection = $dynamicTable ? $dynamicTable->getConnectionName() : config('database.default');

        DB::connection($connection)->table($table)->where('id', $id)->delete();

        return $this->success(null, 'Resource deleted successfully');
    }

    /**
     * Check if table exists and is active.
     */
    protected function checkTableStatus($table)
    {
        $dynamicTable = \App\Models\DynamicTable::where('table_name', $table)->first();
        $connection = $dynamicTable ? $dynamicTable->getConnectionName() : config('database.default');

        if (! $table || ! Schema::connection($connection)->hasTable($table)) {
            return $this->error("Resource {$table} not found", 404);
        }

        // Validasi status aktif di tabel dynamic_tables
        if ($dynamicTable && ! $dynamicTable->is_active) {
            return $this->error("Resource {$table} is inactive", 403);
        }

        return null;
    }
}
