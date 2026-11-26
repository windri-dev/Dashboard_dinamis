<?php

namespace App\Services;

use App\Models\DynamicTable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class SemiManualDataService
{
    /**
     * Get processed table schema for UI generation
     */
    public function getProcessedSchema(DynamicTable $table)
    {
        $columns = $this->getTableSchema($table->table_name);

        return collect($columns)
            ->filter(fn ($col) => ! in_array($col['name'], ['id', 'created_at', 'updated_at']))
            ->map(function ($col) {
                $col['placeholder'] = $this->getPlaceholderForColumn($col);
                $col['hint'] = $this->getHintForColumn($col);

                return $col;
            })
            ->values()
            ->all();
    }

    /**
     * Get raw table schema with type mapping
     */
    public function getTableSchema($tableName)
    {
        try {
            // Using DESCRIBE for MySQL - Standardize this later for other DBs if needed
            $columns = DB::select("DESCRIBE {$tableName}");

            return collect($columns)->map(function ($column) {
                return [
                    'name' => $column->Field,
                    'type' => $this->mapMysqlTypeToInput($column->Type),
                    'nullable' => $column->Null === 'YES',
                    'default' => $column->Default,
                    'mysql_type' => $column->Type,
                ];
            })->toArray();

        } catch (\Exception $e) {
            Log::warning("Failed to DESCRIBE table {$tableName}, falling back to Schema facade", ['error' => $e->getMessage()]);
            $columnNames = Schema::getColumnListing($tableName);

            return collect($columnNames)->map(fn ($name) => [
                'name' => $name,
                'type' => 'text',
                'nullable' => true,
                'default' => null,
                'mysql_type' => 'unknown',
            ])->toArray();
        }
    }

    protected function mapMysqlTypeToInput($mysqlType)
    {
        $type = strtolower($mysqlType);

        if (str_contains($type, 'int')) {
            return 'number';
        }
        if (str_contains($type, 'decimal') || str_contains($type, 'float') || str_contains($type, 'double')) {
            return 'number';
        }
        if (str_contains($type, 'date')) {
            return 'date';
        }
        if (str_contains($type, 'datetime') || str_contains($type, 'timestamp')) {
            return 'datetime-local';
        }
        if (str_contains($type, 'time')) {
            return 'time';
        }
        if (str_contains($type, 'text')) {
            return 'textarea';
        }
        if (str_contains($type, 'enum')) {
            return 'select';
        }
        if (str_contains($type, 'bool') || str_contains($type, 'tinyint(1)')) {
            return 'checkbox';
        }

        return 'text';
    }

    protected function getPlaceholderForColumn($column)
    {
        $name = strtolower($column['name']);
        $type = $column['type'];

        $placeholders = [
            'nama' => 'Contoh: Ahmad Budi Santoso',
            'name' => 'Contoh: Ahmad Budi Santoso',
            'email' => 'Contoh: ahmad.budi@gmail.com',
            'phone' => 'Contoh: 081234567890',
            'telp' => 'Contoh: 081234567890',
            'hp' => 'Contoh: 081234567890',
            'domain' => 'Contoh: example.com',
            'website' => 'Contoh: https://www.example.com',
            'url' => 'Contoh: https://www.example.com',
            'alamat' => 'Contoh: Jl. Sudirman No. 123, Jakarta',
            'address' => 'Contoh: Jl. Sudirman No. 123, Jakarta',
            'umur' => 'Contoh: 25',
            'age' => 'Contoh: 25',
            'harga' => 'Contoh: 5000000',
            'price' => 'Contoh: 5000000',
            'gaji' => 'Contoh: 5000000',
        ];

        foreach ($placeholders as $key => $val) {
            if (str_contains($name, $key)) {
                return $val;
            }
        }

        switch ($type) {
            case 'number': return 'Contoh: 123';
            case 'date': return 'Contoh: 2024-01-15';
            case 'datetime-local': return 'Contoh: 2024-01-15T10:30';
            case 'time': return 'Contoh: 10:30';
            default: return 'Masukkan '.ucwords(str_replace('_', ' ', $name));
        }
    }

    protected function getHintForColumn($column)
    {
        $name = strtolower($column['name']);
        $type = $column['type'];

        if (str_contains($name, 'email')) {
            return 'AI akan generate email dengan format dan domain serupa';
        }
        if (str_contains($name, 'nama') || str_contains($name, 'name')) {
            return 'AI akan generate nama dengan pola serupa';
        }
        if (str_contains($name, 'phone')) {
            return 'AI akan generate nomor HP dengan format serupa';
        }
        if (str_contains($name, 'domain') || str_contains($name, 'website')) {
            return 'AI akan generate domain/URL dengan pola serupa';
        }

        switch ($type) {
            case 'number': return 'AI akan generate angka dalam range serupa';
            case 'date': return 'AI akan generate tanggal dalam range ±1 tahun';
            case 'textarea': return 'AI akan generate teks dengan panjang dan gaya serupa';
            default: return 'AI akan mempelajari pattern dan generate data serupa';
        }
    }
}
