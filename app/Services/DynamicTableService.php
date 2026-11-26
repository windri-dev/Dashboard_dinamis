<?php

namespace App\Services;

use App\Models\DynamicMenuItem;
use App\Models\DynamicTable;
use App\Models\TableColumn;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DynamicTableService
{
    protected $schemaManager;

    public function __construct(SchemaManagerService $schemaManager)
    {
        $this->schemaManager = $schemaManager;
    }

    public function createTable(array $data)
    {
        if (empty($data['table_name'])) {
            $data['table_name'] = $this->generateUniqueTableName($data['name']);
        }

        // DDL operations (createPhysicalTable) cause implicit commits in MySQL.
        $table = DynamicTable::create($data);
        $this->schemaManager->createPhysicalTable($table->getConnectionName(), $table->table_name);

        return $table;
    }

    /**
     * Register an existing table from database
     */
    public function registerExistingTable(array $data)
    {
        $table = DynamicTable::create($data);

        $connection = $table->getConnectionName();
        $columns = $this->schemaManager->listColumns($connection, $table->table_name);

        foreach ($columns as $index => $column) {
            TableColumn::create([
                'dynamic_table_id' => $table->id,
                'name' => Str::title(str_replace('_', ' ', $column['name'])),
                'column_name' => $column['name'],
                'type' => $this->mapNativeToInternalType($column['type_name']),
                'is_required' => ! $column['nullable'],
                'order' => $index,
                'is_active' => true,
            ]);
        }

        return $table;
    }

    protected function mapNativeToInternalType(string $nativeType): string
    {
        $nativeType = strtolower($nativeType);

        if (str_contains($nativeType, 'int')) {
            if (str_contains($nativeType, 'tiny')) {
                return 'tinyint';
            }
            if (str_contains($nativeType, 'small')) {
                return 'smallint';
            }
            if (str_contains($nativeType, 'big')) {
                return 'bigint';
            }

            return 'integer';
        }

        if (str_contains($nativeType, 'char') || str_contains($nativeType, 'varchar')) {
            return 'string';
        }
        if (str_contains($nativeType, 'text')) {
            return 'text';
        }
        if (str_contains($nativeType, 'bool') || str_contains($nativeType, 'bit')) {
            return 'boolean';
        }
        if (str_contains($nativeType, 'date')) {
            return 'date';
        }
        if (str_contains($nativeType, 'time')) {
            return 'datetime';
        }
        if (str_contains($nativeType, 'decimal') || str_contains($nativeType, 'numeric')) {
            return 'decimal';
        }
        if (str_contains($nativeType, 'float')) {
            return 'float';
        }
        if (str_contains($nativeType, 'double')) {
            return 'double';
        }
        if (str_contains($nativeType, 'json')) {
            return 'json';
        }
        if (str_contains($nativeType, 'blob') || str_contains($nativeType, 'binary')) {
            return 'binary';
        }

        return 'string';
    }

    /**
     * Delete a dynamic table and its physical table
     */
    public function deleteTable(DynamicTable $dynamicTable)
    {
        // Check if table is being used by menus
        $isUsed = DynamicMenuItem::where('link_type', 'table')
            ->where('link_value', $dynamicTable->id)
            ->exists();

        if ($isUsed) {
            throw new \Exception('Tabel sedang digunakan oleh menu item. Hapus menu item terlebih dahulu.');
        }

        // Use transaction for data integrity
        return DB::transaction(function () use ($dynamicTable) {
            // Delete related records
            $dynamicTable->columns()->delete();

            // Delete API endpoints for this table
            \App\Models\ApiEndpoint::where('table_id', $dynamicTable->id)->delete();

            // Delete backup schedules
            \App\Models\BackupSchedule::where('dynamic_table_id', $dynamicTable->id)->delete();

            // Delete permissions for this table's menu
            if ($dynamicTable->menu_id) {
                \App\Models\Permission::where('menu_id', $dynamicTable->menu_id)->delete();
            }

            // Clear cache
            \Illuminate\Support\Facades\Cache::forget("table_{$dynamicTable->table_name}");

            // Drop physical table
            $this->schemaManager->dropPhysicalTable($dynamicTable->getConnectionName(), $dynamicTable->table_name);

            // Delete the table record
            return $dynamicTable->delete();
        });
    }

    /**
     * Add a column to an existing dynamic table
     */
    public function addColumn(DynamicTable $dynamicTable, array $data)
    {
        // Validation for auto-increment uniqueness using SchemaManager
        if ($this->isAutoIncrement($data['type'])) {
            if ($this->schemaManager->hasAutoIncrementColumn($dynamicTable->getConnectionName(), $dynamicTable->table_name)) {
                throw new \Exception('Tabel sudah memiliki kolom auto increment.');
            }
        }

        $data['dynamic_table_id'] = $dynamicTable->id;
        if (empty($data['column_name'])) {
            $data['column_name'] = Str::snake(Str::slug($data['name'], '_'));
        }

        $column = TableColumn::create($data);
        $this->schemaManager->addColumn($dynamicTable->getConnectionName(), $dynamicTable->table_name, $column);

        return $column;
    }

    /**
     * Update an existing column
     */
    public function updateColumn(TableColumn $column, array $data)
    {
        // Check if changing to/from auto-increment
        if (($data['type'] ?? $column->type) !== $column->type) {
            if ($this->isAutoIncrement($data['type'] ?? $column->type) || $this->isAutoIncrement($column->type)) {
                throw new \Exception('Kolom auto increment tidak dapat diubah tipe datanya via update.');
            }
        }

        $oldType = $column->type;
        $oldOptions = $column->options;

        $column->update($data);

        // If type or options changed, update physical table
        if (($data['type'] ?? $oldType) !== $oldType || ($data['options'] ?? $oldOptions) !== $oldOptions) {
            $this->schemaManager->changeColumn(
                $column->dynamicTable->getConnectionName(),
                $column->dynamicTable->table_name,
                $column,
                $data['type'] ?? $oldType,
                $data['options'] ?? $oldOptions
            );
        }

        return $column;
    }

    /**
     * Helper to generate a unique table name slug
     */
    protected function generateUniqueTableName(string $name): string
    {
        $baseName = 'dyn_'.Str::slug($name, '_');
        $tableName = $baseName;
        $counter = 1;

        while (DynamicTable::where('table_name', $tableName)->exists()) {
            $tableName = $baseName.'_'.$counter;
            $counter++;
        }

        return $tableName;
    }

    /**
     * Remove a column from a dynamic table
     */
    public function removeColumn(TableColumn $column)
    {
        $this->schemaManager->removeColumn(
            $column->dynamicTable->getConnectionName(),
            $column->dynamicTable->table_name,
            $column->column_name
        );

        return $column->delete();
    }

    protected function isAutoIncrement(string $type): bool
    {
        return in_array($type, $this->getAutoIncrementTypes());
    }

    protected function getAutoIncrementTypes(): array
    {
        return ['increments', 'bigincrements', 'smallincrements', 'tinyincrements'];
    }
}
