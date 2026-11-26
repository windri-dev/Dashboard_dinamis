<?php

namespace App\Services;

use App\Models\ApiEndpoint;
use App\Models\DynamicTable;

class ApiEndpointService
{
    /**
     * Create or update an API endpoint
     */
    public function saveEndpoint(array $data, ?ApiEndpoint $endpoint = null)
    {
        $data['ip_whitelist'] = $this->parseIpList($data['ip_whitelist'] ?? '');
        $data['ip_blacklist'] = $this->parseIpList($data['ip_blacklist'] ?? '');

        // Ensure allowed_columns is updated (if missing from request, it means all unchecked)
        $data['allowed_columns'] = $data['allowed_columns'] ?? [];

        // Handle pagination settings - ensure it's always set
        $paginationData = $data['pagination_settings'] ?? [];
        $data['pagination_settings'] = [
            'enabled' => isset($paginationData['enabled']) && ($paginationData['enabled'] == '1' || $paginationData['enabled'] === true),
            'fields' => $paginationData['fields'] ?? [],
        ];

        if ($endpoint) {
            $endpoint->update($data);

            return $endpoint;
        }

        return ApiEndpoint::create($data);
    }

    /**
     * Generate standard CRUD endpoints for a dynamic table
     */
    public function generateCrudForTable(DynamicTable $table, array $defaults = [])
    {
        $tableName = $table->table_name;
        $displayName = $table->name;

        $endpoints = [
            ['name' => "Get All {$displayName}", 'endpoint' => "api/dynamic/{$tableName}", 'method' => 'GET'],
            ['name' => "Get Single {$displayName}", 'endpoint' => "api/dynamic/{$tableName}/{{id}}", 'method' => 'GET'],
            ['name' => "Create {$displayName}", 'endpoint' => "api/dynamic/{$tableName}", 'method' => 'POST'],
            ['name' => "Update {$displayName}", 'endpoint' => "api/dynamic/{$tableName}/{{id}}", 'method' => 'PUT'],
            ['name' => "Delete {$displayName}", 'endpoint' => "api/dynamic/{$tableName}/{{id}}", 'method' => 'DELETE'],
        ];

        $createdCount = 0;
        foreach ($endpoints as $e) {
            $exists = ApiEndpoint::where('endpoint', $e['endpoint'])
                ->where('method', $e['method'])
                ->exists();

            if (! $exists) {
                ApiEndpoint::create(array_merge($e, $defaults, [
                    'table_name' => $tableName,
                    'is_active' => true,
                    'description' => "Auto-generated CRUD for {$displayName}",
                ]));
                $createdCount++;
            }
        }

        return $createdCount;
    }

    /**
     * Parse comma/newline separated IP strings into an array
     */
    public function parseIpList($input)
    {
        if (empty($input)) {
            return [];
        }
        if (is_array($input)) {
            return $input;
        }

        return array_values(array_filter(
            array_map('trim', preg_split('/[\r\n,]+/', $input))
        ));
    }
}
