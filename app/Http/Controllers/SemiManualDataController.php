<?php

namespace App\Http\Controllers;

use App\Models\DynamicTable;
use App\Services\DataGeneratorService;
use App\Services\SemiManualDataService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;

class SemiManualDataController extends Controller
{
    protected $dataGenerator;

    protected $schemaService;

    public function __construct(DataGeneratorService $dataGenerator, SemiManualDataService $schemaService)
    {
        $this->dataGenerator = $dataGenerator;
        $this->schemaService = $schemaService;
    }

    /**
     * Show semi-manual data generation form
     */
    public function create(Request $request)
    {
        $tableId = $request->get('table_id');
        if (! $tableId) {
            $tables = DynamicTable::all(['id', 'name', 'table_name']);

            return view('settings.semi-manual-generator-select', compact('tables'));
        }

        $table = DynamicTable::findOrFail($tableId);
        $userColumns = $this->schemaService->getProcessedSchema($table);

        return view('settings.semi-manual-generator-new', compact('table', 'userColumns'));
    }

    /**
     * Store pattern-based semi-manual data
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'table_id' => 'required|exists:dynamic_tables,id',
            'record_count' => 'required|integer|min:2|max:10000',
            'sample_data' => 'required|array|min:1',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validasi gagal',
                'errors' => $validator->errors(),
            ], 422);
        }

        // Filter empty values from sample_data
        $sampleData = array_filter($request->sample_data, fn ($v) => ! empty(trim($v)));

        if (empty($sampleData)) {
            return response()->json([
                'success' => false,
                'message' => 'Harap isi minimal 1 field sebagai pattern untuk AI',
            ], 422);
        }

        try {
            $table = DynamicTable::findOrFail($request->table_id);

            if (! Schema::hasTable($table->table_name)) {
                return response()->json([
                    'success' => false,
                    'message' => "Tabel '{$table->table_name}' tidak ada di database",
                ], 404);
            }

            $result = $this->dataGenerator->generateFromPattern(
                $table,
                $sampleData,
                $request->record_count
            );

            return response()->json([
                'success' => true,
                'message' => '🎉 Berhasil generate '.($result['generated_count'] ?? 0).' record!',
                'details' => $result,
                'execution_time' => round(microtime(true) - LARAVEL_START, 3).'s',
            ]);

        } catch (\Exception $e) {
            Log::error('Error in semi-manual store: '.$e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Gagal generate data',
                'error' => app()->environment('production') ? 'Terjadi kesalahan internal' : $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Preview pattern-based data without saving
     */
    public function preview(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'table_id' => 'required|exists:dynamic_tables,id',
            'sample_data' => 'required|array',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $sampleData = array_filter($request->sample_data, fn ($v) => ! empty(trim($v)));
        if (empty($sampleData)) {
            return response()->json(['success' => false, 'message' => 'Isi minimal 1 field pattern'], 422);
        }

        try {
            $table = DynamicTable::findOrFail($request->table_id);
            $previewData = $this->dataGenerator->generateFromPattern($table, $sampleData, 5, true);

            return response()->json([
                'success' => true,
                'preview_data' => $previewData['data'] ?? [],
                'pattern_analysis' => $previewData['pattern_analysis'] ?? [],
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'error' => $e->getMessage()], 500);
        }
    }
}
