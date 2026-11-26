<?php

namespace App\Services;

use App\Models\TableColumn;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SchemaManagerService
{
    /**
     * Add a column to a physical database table
     */
    public function addColumn(string $connection, string $tableName, TableColumn $columnModel): void
    {
        // If trying to add auto increment column, check if table already has one
        $autoIncrementTypes = ['increments', 'bigincrements', 'smallincrements', 'tinyincrements'];
        if (in_array($columnModel->type, $autoIncrementTypes)) {
            if ($this->hasAutoIncrementColumn($connection, $tableName)) {
                throw new \Exception("Tabel '{$tableName}' sudah memiliki kolom auto increment.");
            }
        }

        if (! Schema::connection($connection)->hasColumn($tableName, $columnModel->column_name)) {
            Schema::connection($connection)->table($tableName, function ($table) use ($columnModel) {
                $column = $this->applyColumnType($table, $columnModel->type, $columnModel->column_name, $columnModel->options);

                if ($column && ! $columnModel->is_required) {
                    $column->nullable();
                }
            });
        }
    }

    /**
     * Change an existing column's type/options
     */
    public function changeColumn(string $connection, string $tableName, TableColumn $columnModel, string $newType, ?array $newOptions = null): void
    {
        if (Schema::connection($connection)->hasColumn($tableName, $columnModel->column_name)) {
            Schema::connection($connection)->table($tableName, function ($table) use ($columnModel, $newType, $newOptions) {
                // MySQL specific: cannot change to auto-increment using ->change()
                if (str_contains($newType, 'increments')) {
                    throw new \Exception('Auto increment columns cannot be changed. Please drop and recreate the column.');
                }

                $column = $this->applyColumnType($table, $newType, $columnModel->column_name, $newOptions);

                if ($column) {
                    $column->change();
                    if (! ($newOptions['required'] ?? $columnModel->is_required)) {
                        $column->nullable();
                    }
                }
            });
        }
    }

    /**
     * Remove a column from a physical table
     */
    public function removeColumn(string $connection, string $tableName, string $columnName): void
    {
        if (Schema::connection($connection)->hasColumn($tableName, $columnName)) {
            Schema::connection($connection)->table($tableName, function ($table) use ($columnName) {
                $table->dropColumn($columnName);
            });
        }
    }

    /**
     * Check if table has an auto increment column
     */
    public function hasAutoIncrementColumn(string $connection, string $tableName): bool
    {
        try {
            // MySQL specific
            $result = DB::connection($connection)->select("SHOW COLUMNS FROM `{$tableName}` WHERE Extra LIKE '%auto_increment%'");

            return count($result) > 0;
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Create a physical database table with default columns
     */
    public function createPhysicalTable(string $connection, string $tableName): void
    {
        if (! Schema::connection($connection)->hasTable($tableName)) {
            Schema::connection($connection)->create($tableName, function ($table) {
                $table->id();
                $table->timestamps();
            });
        }
    }

    /**
     * Drop a physical database table
     */
    public function dropPhysicalTable(string $connection, string $tableName): void
    {
        Schema::connection($connection)->dropIfExists($tableName);
    }

    /**
     * List all tables in a specific connection
     */
    public function listTables(string $connection): array
    {
        return Schema::connection($connection)->getTables();
    }

    /**
     * List all columns and their metadata for a specific table
     */
    public function listColumns(string $connection, string $tableName): array
    {
        return Schema::connection($connection)->getColumns($tableName);
    }

    /**
     * Map internal types to Blueprint methods
     */
    protected function applyColumnType($table, $type, $name, $options = [])
    {
        switch ($type) {
            case 'increments': return $table->increments($name);
            case 'bigincrements': return $table->bigIncrements($name);
            case 'smallincrements': return $table->smallIncrements($name);
            case 'tinyincrements': return $table->tinyIncrements($name);

            case 'string': return $table->string($name, $options['max_length'] ?? 255);
            case 'char': return $table->char($name, $options['max_length'] ?? 100);
            case 'text': return $table->text($name);
            case 'longtext': return $table->longText($name);
            case 'mediumtext': return $table->mediumText($name);

            case 'integer': return $table->integer($name);
            case 'bigint': return $table->bigInteger($name);
            case 'smallint': return $table->smallInteger($name);
            case 'tinyint': return $table->tinyInteger($name);
            case 'unsignedinteger': return $table->unsignedInteger($name);
            case 'unsignedbigint': return $table->unsignedBigInteger($name);
            case 'unsignedsmallint': return $table->unsignedSmallInteger($name);
            case 'unsignedtinyint': return $table->unsignedTinyInteger($name);
            case 'decimal': return $table->decimal($name, $options['precision'] ?? 10, $options['scale'] ?? 2);
            case 'unsigneddecimal': return $table->unsignedDecimal($name, $options['precision'] ?? 10, $options['scale'] ?? 2);
            case 'float': return $table->float($name);
            case 'double': return $table->double($name);

            case 'date': return $table->date($name);
            case 'time': return $table->time($name);
            case 'datetime': return $table->dateTime($name);
            case 'timestamp': return $table->timestamp($name);
            case 'timestamptz': return $table->timestampTz($name);
            case 'year': return $table->year($name);

            case 'boolean': return $table->boolean($name)->default(false);
            case 'enum': return $table->enum($name, $options['values'] ?? ['option1', 'option2']);
            case 'json': return $table->json($name);
            case 'jsonb': return $table->jsonb($name);

            case 'binary': return $table->binary($name);
            case 'longbinary': return $table->longText($name); // BLOB alias
            case 'uuid': return $table->uuid($name);
            case 'ulid': return $table->ulid($name);
            case 'ipaddress': return $table->ipAddress($name);
            case 'macaddress': return $table->macAddress($name);

            case 'file':
            case 'image':
            case 'email':
            case 'url':
            case 'password':
            case 'select':
            case 'radio':
            case 'checkbox':
                return $table->string($name, 500);

            default:
                return $table->string($name, 255);
        }
    }
}
