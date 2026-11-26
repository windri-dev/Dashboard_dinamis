<?php

namespace App\Traits;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

trait ValidatesTableNames
{
    /**
     * Validate and sanitize table name
     *
     * @throws \InvalidArgumentException
     */
    protected function validateTableName(string $tableName): string
    {
        // 1. Check format (alphanumeric and underscore only)
        if (! preg_match('/^[a-zA-Z0-9_]+$/', $tableName)) {
            throw new \InvalidArgumentException("Invalid table name format: {$tableName}");
        }

        // 2. Check length
        if (strlen($tableName) > 64) {
            throw new \InvalidArgumentException("Table name too long: {$tableName}");
        }

        // 3. Verify table exists (cached for performance)
        $exists = Cache::remember("table_exists_{$tableName}", 3600, function () use ($tableName) {
            return Schema::hasTable($tableName);
        });

        if (! $exists) {
            throw new \InvalidArgumentException("Table does not exist: {$tableName}");
        }

        return $tableName;
    }

    /**
     * Validate column name
     *
     * @throws \InvalidArgumentException
     */
    protected function validateColumnName(string $tableName, string $columnName): string
    {
        // 1. Check format
        if (! preg_match('/^[a-zA-Z0-9_]+$/', $columnName)) {
            throw new \InvalidArgumentException("Invalid column name: {$columnName}");
        }

        // 2. Verify column exists in table
        $columns = Cache::remember("table_columns_{$tableName}", 3600, function () use ($tableName) {
            return Schema::getColumnListing($tableName);
        });

        if (! in_array($columnName, $columns)) {
            throw new \InvalidArgumentException("Column does not exist: {$columnName}");
        }

        return $columnName;
    }

    /**
     * Validate multiple column names
     */
    protected function validateColumnNames(string $tableName, array $columnNames): array
    {
        $validatedColumns = [];

        foreach ($columnNames as $columnName) {
            try {
                $validatedColumns[] = $this->validateColumnName($tableName, $columnName);
            } catch (\InvalidArgumentException $e) {
                // Skip invalid columns
                continue;
            }
        }

        return $validatedColumns;
    }
}
