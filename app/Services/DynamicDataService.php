<?php

namespace App\Services;

use App\Models\DynamicTable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DynamicDataService
{
    /**
     * Get paginated data from a dynamic table with filtering and sorting
     */
    public function getPaginatedData(DynamicTable $table, array $params)
    {
        $query = DB::table($table->table_name);
        $allColumns = $table->columns()->pluck('column_name')->toArray();

        // Apply filters - Whitelisting check
        if (! empty($params['filters']) && is_array($params['filters'])) {
            foreach ($params['filters'] as $column => $value) {
                if ($value !== null && $value !== '' && in_array($column, $allColumns)) {
                    $query->where($column, 'like', "%{$value}%");
                }
            }
        }

        // Apply search
        if (! empty($params['search'])) {
            $search = $params['search'];
            $searchableColumns = $table->columns()->where('is_searchable', true)->pluck('column_name')->toArray();

            if (! empty($searchableColumns)) {
                $query->where(function ($q) use ($searchableColumns, $search) {
                    foreach ($searchableColumns as $col) {
                        $q->orWhere($col, 'like', "%{$search}%");
                    }
                });
            }
        }

        // Apply sorting - Whitelisting check
        $sortColumn = $params['sort_by'] ?? 'id';
        $sortOrder = strtolower($params['sort_order'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        if (in_array($sortColumn, $allColumns) || $sortColumn === 'id') {
            $query->orderBy($sortColumn, $sortOrder);
        } else {
            $query->orderBy('id', 'desc');
        }

        $perPage = (int) ($params['per_page'] ?? 10);

        return $query->paginate($perPage);
    }

    /**
     * Store data into a dynamic table
     */
    public function storeData(DynamicTable $table, array $data)
    {
        $processedData = $this->processInputData($table, $data);
        $processedData['created_at'] = now();
        $processedData['updated_at'] = now();

        $id = DB::table($table->table_name)->insertGetId($processedData);

        return DB::table($table->table_name)->where('id', $id)->first();
    }

    /**
     * Update data in a dynamic table
     */
    public function updateData(DynamicTable $table, $id, array $data)
    {
        $processedData = $this->processInputData($table, $data);
        $processedData['updated_at'] = now();

        DB::table($table->table_name)->where('id', $id)->update($processedData);

        return DB::table($table->table_name)->where('id', $id)->first();
    }

    /**
     * Delete data from a dynamic table
     */
    public function deleteData(DynamicTable $table, $id)
    {
        $row = DB::table($table->table_name)->where('id', $id)->first();
        if (! $row) {
            return false;
        }

        // Cleanup files if any
        $this->cleanupFiles($table, (array) $row);

        return DB::table($table->table_name)->where('id', $id)->delete();
    }

    /**
     * Process input data (handle file uploads, hashing, etc.)
     */
    protected function processInputData(DynamicTable $table, array $data)
    {
        $processed = [];
        $columns = $table->columns->keyBy('column_name');

        foreach ($data as $key => $value) {
            if (! $columns->has($key)) {
                continue;
            }

            $column = $columns->get($key);

            // Handle file uploads
            if ($value instanceof UploadedFile) {
                $processed[$key] = $this->handleFileUpload($table, $key, $value);

                continue;
            }

            // Handle passwords
            if ($column->type === 'password' && ! empty($value)) {
                $processed[$key] = bcrypt($value);

                continue;
            }

            // Handle JSON
            if (in_array($column->type, ['json', 'jsonb']) && is_array($value)) {
                $processed[$key] = json_encode($value);

                continue;
            }

            $processed[$key] = $value;
        }

        return $processed;
    }

    protected function handleFileUpload(DynamicTable $table, string $columnName, UploadedFile $file)
    {
        $path = "uploads/{$table->table_name}/{$columnName}";

        return $file->store($path, 'public');
    }

    protected function cleanupFiles(DynamicTable $table, array $row)
    {
        $fileColumns = $table->columns()->whereIn('type', ['file', 'image'])->pluck('column_name')->toArray();
        foreach ($fileColumns as $col) {
            if (! empty($row[$col])) {
                Storage::disk('public')->delete($row[$col]);
            }
        }
    }
}
