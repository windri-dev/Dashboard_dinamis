<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\CsvExportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CsvExportController extends Controller
{
    protected $csvExportService;

    public function __construct(CsvExportService $csvExportService)
    {
        $this->csvExportService = $csvExportService;
    }

    /**
     * Export a specific table to CSV
     * POST /api/v1/export/{tableName}
     */
    public function exportTable(Request $request, $tableName)
    {
        $result = $this->csvExportService->exportTable($tableName, null, $request);

        if ($result['success']) {
            return response()->json([
                'success' => true,
                'message' => 'CSV export successful',
                'data' => $result,
            ]);
        }

        return response()->json([
            'success' => false,
            'message' => 'CSV export failed',
            'error' => $result['error'] ?? 'Unknown error',
        ], 500);
    }

    /**
     * Export all active dynamic tables to CSV
     * POST /api/v1/export/all
     */
    public function exportAll(Request $request)
    {
        $results = $this->csvExportService->exportAllTables();

        $successCount = count(array_filter($results, fn ($r) => $r['success']));
        $totalRecords = array_sum(array_column($results, 'records'));

        return response()->json([
            'success' => true,
            'message' => 'CSV export completed',
            'data' => [
                'total_tables' => count($results),
                'successful' => $successCount,
                'total_records' => $totalRecords,
                'results' => $results,
            ],
        ]);
    }

    /**
     * List all exported CSV files
     * GET /api/v1/export/list
     */
    public function listExports(Request $request)
    {
        $tableName = $request->query('table');
        $exports = $this->csvExportService->listExports($tableName);

        return response()->json([
            'success' => true,
            'data' => $exports,
        ]);
    }

    /**
     * Download a specific CSV file
     * GET /api/v1/export/download/{filename}
     */
    public function download($filename)
    {
        $path = "exports/csv/{$filename}";

        if (! Storage::exists($path)) {
            return response()->json([
                'success' => false,
                'error' => 'File not found',
            ], 404);
        }

        return Storage::download($path);
    }

    /**
     * Clean up old CSV files
     * POST /api/v1/export/cleanup
     */
    public function cleanup(Request $request)
    {
        $keepDays = $request->input('keep_days', 30);
        $deleted = $this->csvExportService->cleanupOldFiles($keepDays);

        return response()->json([
            'success' => true,
            'message' => 'Cleanup completed',
            'data' => [
                'deleted_count' => count($deleted),
                'keep_days' => $keepDays,
                'deleted_files' => $deleted,
            ],
        ]);
    }
}
