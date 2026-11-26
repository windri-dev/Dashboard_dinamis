<?php

namespace App\Services;

use App\Models\DynamicTable;
use App\Traits\DynamicApiTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class CsvExportService
{
    use DynamicApiTrait;

    /**
     * Export a single table to CSV
     */
    public function exportTable(string $tableName, ?string $customPath = null, ?Request $request = null): array
    {
        $startTime = microtime(true);

        try {
            // Validate table exists
            $dynamicTable = DynamicTable::where('table_name', $tableName)->first();

            if (! $dynamicTable) {
                throw new \Exception("Table {$tableName} not found in dynamic_tables");
            }

            // Generate filename with timestamp
            $date = now()->format('Y-m-d');
            $filename = "{$tableName}_{$date}.csv";
            $path = $customPath ?? "exports/csv/{$filename}";

            // Get data from table with dynamic params (filters, sorts)
            $query = DB::table($tableName);

            if ($request) {
                $this->applyDynamicParams($query, $request, $tableName);
            } else {
                // Default sort if no request provided
                if (\Schema::hasColumn($tableName, 'id')) {
                    $query->orderBy('id', 'desc');
                }
            }

            $data = $query->get();

            if ($data->isEmpty()) {
                Log::warning("Table {$tableName} is empty, skipping export");

                return [
                    'success' => false,
                    'message' => 'Table is empty',
                    'table' => $tableName,
                    'records' => 0,
                ];
            }

            // Convert to array and get headers
            $dataArray = $data->toArray();
            $headers = array_keys((array) $dataArray[0]);

            // Create CSV content
            $csvContent = $this->generateCsvContent($headers, $dataArray);

            // Save to storage
            Storage::put($path, $csvContent);

            $executionTime = microtime(true) - $startTime;

            Log::info('CSV Export Success', [
                'table' => $tableName,
                'records' => count($dataArray),
                'file' => $path,
                'execution_time' => round($executionTime, 2).'s',
            ]);

            return [
                'success' => true,
                'table' => $tableName,
                'records' => count($dataArray),
                'file' => $path,
                'full_path' => Storage::path($path),
                'execution_time' => round($executionTime, 2),
            ];

        } catch (\Exception $e) {
            Log::error('CSV Export Failed', [
                'table' => $tableName,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'table' => $tableName,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Export all active dynamic tables
     */
    public function exportAllTables(): array
    {
        $results = [];
        $tables = DynamicTable::where('is_active', true)->get();

        foreach ($tables as $table) {
            $results[] = $this->exportTable($table->table_name);
        }

        return $results;
    }

    /**
     * Generate CSV content with UTF-8 BOM for Excel compatibility
     */
    protected function generateCsvContent(array $headers, array $data): string
    {
        $output = fopen('php://temp', 'r+');

        // Add UTF-8 BOM for Excel compatibility
        fwrite($output, "\xEF\xBB\xBF");

        // Write headers
        fputcsv($output, $headers);

        // Write data rows
        foreach ($data as $row) {
            fputcsv($output, (array) $row);
        }

        rewind($output);
        $csvContent = stream_get_contents($output);
        fclose($output);

        return $csvContent;
    }

    /**
     * Clean up old CSV files (keep last N days)
     */
    public function cleanupOldFiles(int $keepDays = 30): array
    {
        $deleted = [];
        $cutoffDate = now()->subDays($keepDays);

        $files = Storage::files('exports/csv');

        foreach ($files as $file) {
            $lastModified = Storage::lastModified($file);

            if ($lastModified < $cutoffDate->timestamp) {
                Storage::delete($file);
                $deleted[] = $file;
            }
        }

        Log::info('CSV Cleanup completed', [
            'deleted_count' => count($deleted),
            'keep_days' => $keepDays,
        ]);

        return $deleted;
    }

    /**
     * Get list of exported CSV files
     */
    public function listExports(?string $tableName = null): array
    {
        $files = Storage::files('exports/csv');
        $exports = [];

        foreach ($files as $file) {
            $filename = basename($file);

            // Filter by table name if specified
            if ($tableName && ! str_starts_with($filename, $tableName.'_')) {
                continue;
            }

            $exports[] = [
                'filename' => $filename,
                'path' => $file,
                'size' => Storage::size($file),
                'last_modified' => Storage::lastModified($file),
                'url' => Storage::url($file),
            ];
        }

        // Sort by last modified (newest first)
        usort($exports, fn ($a, $b) => $b['last_modified'] <=> $a['last_modified']);

        return $exports;
    }
}
