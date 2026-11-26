<?php

namespace App\Traits;

use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

trait DynamicApiTrait
{
    /**
     * Apply dynamic filters, sorting, and pagination to a query.
     */
    public function applyDynamicParams($query, Request $request, $tableName, $connection = null)
    {
        // 1. Ambil kolom yang tersedia di tabel
        $connection = $connection ?? config('database.default');
        $availableColumns = Schema::connection($connection)->getColumnListing($tableName);

        // 0. Column Projection (Selective Access)
        $apiModel = $request->attributes->get('api_endpoint_model');
        $allowedColumns = $apiModel->allowed_columns ?? [];

        if ($apiModel) {
            \Log::info('API Column Projection Triggered', [
                'endpoint' => $apiModel->name,
                'allowed_columns' => $allowedColumns,
            ]);

            if (! empty($allowedColumns)) {
                // Only select columns that actually exist in the table and are in the allowed list
                $validSelections = array_intersect($allowedColumns, $availableColumns);
                if (! empty($validSelections)) {
                    $query->select($validSelections);
                }
            }
        }

        // 1. Filtering
        // A. Advanced Filtering (Nested)
        // Format: filter[column][operator]=value OR filter[column]=value
        if ($request->has('filter')) {
            $filters = $request->input('filter');
            foreach ($filters as $column => $value) {
                // Check if column exists in table
                if (! in_array($column, $availableColumns)) {
                    continue;
                }

                // STRICT CHECK: If allowed_columns is set, column must be in it
                if (! empty($allowedColumns) && ! in_array($column, $allowedColumns)) {
                    \Log::warning('Unauthorized API Filter Attempt', ['column' => $column, 'endpoint' => $apiModel->name ?? 'N/A']);
                    abort(404);
                }

                if (is_array($value)) {
                    foreach ($value as $operator => $val) {
                        $this->applyOperatorFilter($query, $column, $operator, $val);
                    }
                } else {
                    $query->where($column, $value);
                }
            }
        }

        // B. Flat Filtering (Convenience)
        // Format: ?column=value
        // Exclude system parameters
        $systemParams = ['filter', 'sort', 'search', 'per_page', 'page', 'cursor', 'order_by', 'order_dir', 'api_token'];
        foreach ($request->all() as $key => $value) {
            if (in_array($key, $systemParams)) {
                continue;
            }

            // Only apply if column exists in table
            if (in_array($key, $availableColumns) && $value !== null && $value !== '') {
                // STRICT CHECK: If allowed_columns is set, column must be in it
                if (! empty($allowedColumns) && ! in_array($key, $allowedColumns)) {
                    \Log::warning('Unauthorized API Param Attempt', ['column' => $key, 'endpoint' => $apiModel->name ?? 'N/A']);
                    abort(404);
                }
                $query->where($key, $value);
            }
        }

        // 2. Sorting
        // Format: sort=column (asc), sort=-column (desc), sort=col1,-col2
        if ($request->has('sort')) {
            $sorts = explode(',', $request->input('sort'));
            foreach ($sorts as $sort) {
                $direction = 'asc';
                if (str_starts_with($sort, '-')) {
                    $direction = 'desc';
                    $sort = substr($sort, 1);
                }

                if (in_array($sort, $availableColumns)) {
                    // STRICT CHECK: If allowed_columns is set, column must be in it
                    if (! empty($allowedColumns) && ! in_array($sort, $allowedColumns)) {
                        \Log::warning('Unauthorized API Sort Attempt', ['column' => $sort, 'endpoint' => $apiModel->name ?? 'N/A']);
                        abort(404);
                    }
                    $query->orderBy($sort, $direction);
                }
            }
        } else {
            // Default sort
            if (in_array('id', $availableColumns)) {
                // Implicit rule: id is usually allowed for default sorting even if not selected in projection,
                // BUT if we want to be strict, we check if id is in allowedColumns.
                // However, usually ID is allowed for internal sorting unless explicitly forbidden.
                // Let's keep it safe: only sort if id is in allowedColumns OR allowedColumns is empty.
                if (empty($allowedColumns) || in_array('id', $allowedColumns)) {
                    $query->orderBy('id', 'desc');
                }
            }
        }

        // 3. Search (Global)
        if ($request->has('search')) {
            $search = $request->input('search');

            // For global search, only search in allowed columns
            $searchableColumns = ! empty($allowedColumns)
                ? array_intersect($allowedColumns, $availableColumns)
                : $availableColumns;

            if (! empty($searchableColumns)) {
                $query->where(function ($q) use ($searchableColumns, $search) {
                    foreach ($searchableColumns as $column) {
                        $q->orWhere($column, 'LIKE', "%{$search}%");
                    }
                });
            }
        }

        return $query;
    }

    /**
     * Apply advanced operator filtering.
     */
    protected function applyOperatorFilter(Builder $query, string $column, string $operator, $value)
    {
        switch ($operator) {
            case 'eq': $query->where($column, '=', $value);
                break;
            case 'neq': $query->where($column, '!=', $value);
                break;
            case 'gt': $query->where($column, '>', $value);
                break;
            case 'gte': $query->where($column, '>=', $value);
                break;
            case 'lt': $query->where($column, '<', $value);
                break;
            case 'lte': $query->where($column, '<=', $value);
                break;
            case 'like': $query->where($column, 'LIKE', $value);
                break;
            case 'in':
                $values = is_array($value) ? $value : explode(',', $value);
                $query->whereIn($column, $values);
                break;
            case 'between':
                $values = is_array($value) ? $value : explode(',', $value);
                if (count($values) === 2) {
                    $query->whereBetween($column, $values);
                }
                break;
        }
    }

    /**
     * Standardized pagination response.
     */
    protected function paginateResponse(Builder $query, Request $request)
    {
        $apiModel = $request->attributes->get('api_endpoint_model');
        $settings = $apiModel->pagination_settings ?? [];

        // 1. Check if pagination is enabled (default true)
        if (isset($settings['enabled']) && $settings['enabled'] === false) {
            $limit = $settings['default_per_page'] ?? 10;
            $allData = $query->limit($limit)->get();

            return (object) [
                'items' => $allData,
                'currentPage' => 1,
                'lastPage' => 1,
                'perPage' => $allData->count(),
                'total' => $allData->count(),
                'nextPageUrl' => null,
                'previousPageUrl' => null,
                'is_paginated' => false,
            ];
        }

        // 2. Determine per_page
        $defaultPerPage = $settings['default_per_page'] ?? 15;
        $maxPerPage = $settings['max_per_page'] ?? 5000;

        $perPageInput = $request->input('per_page', $defaultPerPage);

        if ($perPageInput == -1) {
            $total = (clone $query)->count();
            $perPage = $total > 0 ? $total : 1;
        } else {
            $perPage = (int) $perPageInput;
            $perPage = max(1, min($perPage, $maxPerPage));
        }

        return $query->paginate($perPage)->appends($request->query());
    }
}
