<?php

namespace App\Http\Controllers;

use App\Models\DynamicTable;
use App\Models\TableColumn;
use App\Services\DataGeneratorService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class DataGeneratorController extends Controller
{
    protected $dataGeneratorService;

    public function __construct(DataGeneratorService $dataGeneratorService)
    {
        $this->dataGeneratorService = $dataGeneratorService;
    }

    /**
     * Show the data generator interface
     */
    public function index(Request $request)
    {
        try {
            // Get all active dynamic tables
            $tables = DynamicTable::where('is_active', true)
                ->with('activeColumns')
                ->orderBy('name')
                ->get();
            // dd($tables);
            // Debug: Log table information
            Log::info('Data Generator Index - Tables found:', [
                'count' => $tables->count(),
                'tables' => $tables->map(function ($table) {
                    return [
                        'id' => $table->id,
                        'name' => $table->name,
                        'table_name' => $table->table_name,
                        'columns_count' => $table->activeColumns->count(),
                        'columns' => $table->activeColumns->map(function ($col) {
                            return [
                                'name' => $col->column_name,
                                'type' => $col->type,
                                'foreign_table' => $col->foreign_table,
                            ];
                        }),
                    ];
                }),
            ]);

            // Check if this is a direct generation request via GET parameters
            if ($request->has(['table_id', 'record_count']) && $request->isMethod('get')) {
                Log::info('Direct generation request detected via GET', $request->all());

                // Convert GET request to generate request
                return $this->handleDirectGeneration($request);
            }

            return view('settings.data-generator.index', compact('tables'));
        } catch (\Exception $e) {
            Log::error('Error loading data generator: '.$e->getMessage());

            return back()->with('error', 'Gagal memuat halaman data generator: '.$e->getMessage());
        }
    }

    /**
     * Handle direct generation via GET parameters
     */
    private function handleDirectGeneration(Request $request)
    {
        try {
            // Validate basic parameters
            $tableId = (int) $request->get('table_id');
            $recordCount = (int) $request->get('record_count', 10);
            $batchMode = $request->get('batch_mode', 'manual');
            $batchSize = (int) $request->get('batch_size', 100);

            Log::info('Processing direct generation request', [
                'table_id' => $tableId,
                'record_count' => $recordCount,
                'batch_mode' => $batchMode,
                'batch_size' => $batchSize,
            ]);

            // Validate table exists
            $table = DynamicTable::with('activeColumns')->find($tableId);
            if (! $table) {
                return redirect()->route('settings.data-generator.index')
                    ->with('error', 'Tabel dengan ID '.$tableId.' tidak ditemukan');
            }

            // Validate parameters
            if ($recordCount < 1 || $recordCount > 10000) {
                return redirect()->route('settings.data-generator.index')
                    ->with('error', 'Jumlah record harus antara 1 sampai 10,000');
            }

            // Generate data dengan perbedaan batch processing
            if ($batchMode === 'auto') {
                // AUTO: Gunakan batch processing dengan size yang ditentukan
                $result = $this->dataGeneratorService->generateData(
                    $table,
                    $recordCount,
                    $batchSize, // Use specified batch size for auto processing
                    [] // No specific foreign key config for direct generation
                );
            } else {
                // MANUAL: Process semua sekaligus tanpa batch (lebih cepat tapi pakai memory lebih)
                $result = $this->dataGeneratorService->generateData(
                    $table,
                    $recordCount,
                    null, // Process all at once for manual mode
                    [] // No specific foreign key config for direct generation
                );
            }

            Log::info('Direct generation completed', [
                'generated_count' => $result['generated_count'],
                'table' => $table->table_name,
            ]);

            return redirect()->route('settings.data-generator.index')
                ->with('success', "Berhasil generate {$result['generated_count']} data untuk tabel {$table->name}!");

        } catch (\Exception $e) {
            Log::error('Error in direct generation: '.$e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);

            return redirect()->route('settings.data-generator.index')
                ->with('error', 'Gagal generate data: '.$e->getMessage());
        }
    }

    /**
     * Get foreign key options for a table
     */
    public function getForeignKeys(Request $request)
    {
        try {
            $tableId = $request->input('table_id');

            if (! $tableId) {
                return response()->json(['error' => 'Table ID is required'], 400);
            }

            $table = DynamicTable::find($tableId);

            if (! $table) {
                return response()->json(['error' => 'Table not found'], 404);
            }

            // Check if table exists in database
            if (! Schema::hasTable($table->table_name)) {
                return response()->json(['error' => 'Database table does not exist'], 404);
            }

            // Get foreign key columns
            $foreignKeys = TableColumn::where('dynamic_table_id', $tableId)
                ->where('is_active', true)
                ->whereNotNull('foreign_table')
                ->with(['foreignTable'])
                ->get()
                ->map(function ($column) {
                    $foreignData = [];

                    if ($column->foreign_table && Schema::hasTable($column->foreign_table)) {
                        // Get available records from foreign table
                        $foreignData = DB::table($column->foreign_table)
                            ->select('id', DB::raw('COALESCE(name, title, email, id) as display_name'))
                            ->limit(100) // Limit for performance
                            ->get()
                            ->toArray();
                    }

                    return [
                        'column_name' => $column->column_name,
                        'foreign_table' => $column->foreign_table,
                        'display_name' => $column->display_name,
                        'foreign_data' => $foreignData,
                        'has_data' => count($foreignData) > 0,
                    ];
                });

            return response()->json(['foreign_keys' => $foreignKeys]);
        } catch (\Exception $e) {
            Log::error('Error getting foreign keys: '.$e->getMessage());

            return response()->json(['error' => 'Gagal memuat foreign keys: '.$e->getMessage()], 500);
        }
    }

    /**
     * Generate dummy data
     */
    public function generate(Request $request)
    {
        try {
            // Validation
            $request->validate([
                'table_id' => 'required|exists:dynamic_tables,id',
                'record_count' => 'required|integer|min:1|max:10000',
                'batch_mode' => 'required|in:auto,manual',
                'batch_size' => 'nullable|integer|min:10|max:1000',
                'foreign_keys' => 'nullable|array',
                'foreign_keys.*.mode' => 'required_with:foreign_keys|in:auto,manual',
                'foreign_keys.*.value' => 'nullable|integer',
            ], [
                'table_id.required' => 'Pilih tabel terlebih dahulu',
                'table_id.exists' => 'Tabel tidak ditemukan',
                'record_count.required' => 'Jumlah record harus diisi',
                'record_count.integer' => 'Jumlah record harus berupa angka',
                'record_count.min' => 'Minimal 1 record',
                'record_count.max' => 'Maksimal 10.000 record',
                'batch_mode.required' => 'Pilih mode batch processing',
                'batch_size.min' => 'Batch size minimal 10',
                'batch_size.max' => 'Batch size maksimal 1000',
            ]);

            $table = DynamicTable::with('activeColumns')->find($request->table_id);

            if (! $table) {
                return response()->json(['error' => 'Tabel tidak ditemukan'], 404);
            }

            // Check if database table exists
            if (! Schema::hasTable($table->table_name)) {
                return response()->json(['error' => 'Tabel database tidak ditemukan: '.$table->table_name], 404);
            }

            // Check if table has columns
            if ($table->activeColumns->count() === 0) {
                return response()->json(['error' => 'Tabel tidak memiliki kolom aktif'], 400);
            }

            // Determine batch processing strategy
            if ($request->batch_mode === 'auto') {
                // AUTO: Calculate optimal batch size based on record count
                $batchSize = min(100, max(10, intval($request->record_count / 10)));
                Log::info('AUTO mode: calculated batch size', ['batch_size' => $batchSize]);
            } else {
                // MANUAL: User-specified batch size or process all at once
                $batchSize = $request->batch_size ?? null;
                Log::info('MANUAL mode: using batch size', ['batch_size' => $batchSize]);
            }

            // Check initial count before generation
            $initialCount = DB::table($table->table_name)->count();
            Log::info('Initial count before generation:', [
                'table_name' => $table->table_name,
                'initial_count' => $initialCount,
                'requested_count' => $request->record_count,
            ]);

            // Generate data
            $result = $this->dataGeneratorService->generateData(
                $table,
                $request->record_count,
                $batchSize,
                $request->foreign_keys ?? []
            );

            Log::info('Data generation result:', $result);

            if ($result['success']) {
                // Verify data was actually inserted
                $actualCount = DB::table($table->table_name)->count();

                // Check if generated_count exists in result
                $generatedCount = $result['generated_count'] ?? 0;

                Log::info('Verification count after generation:', [
                    'reported_generated' => $generatedCount,
                    'actual_db_count' => $actualCount,
                ]);

                return response()->json([
                    'success' => true,
                    'message' => "Successfully generated {$generatedCount} records",
                    'generated_count' => $generatedCount,
                    'actual_db_count' => $actualCount,
                ]);
            } else {
                $errorMessage = $result['error'] ?? 'Unknown error occurred';

                return response()->json([
                    'error' => $errorMessage,
                ], 400);
            }

        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'error' => 'Validation failed',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            Log::error('Error generating data: '.$e->getMessage());

            return response()->json([
                'error' => 'Gagal generate data: '.$e->getMessage(),
            ], 500);
        }
    }
}
