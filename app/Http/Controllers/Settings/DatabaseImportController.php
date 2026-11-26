<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\DataImport;
use App\Models\DynamicTable;
use App\Services\DatabaseImportService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DatabaseImportController extends Controller
{
    protected DatabaseImportService $importService;

    public function __construct(DatabaseImportService $importService)
    {
        $this->importService = $importService;
    }

    /**
     * Show import form.
     */
    public function index()
    {
        $tables = DynamicTable::where('is_active', true)->get();
        $supportedFormats = $this->importService->getSupportedFormats();
        $importHistory = DataImport::orderBy('created_at', 'desc')->paginate(10);

        return view('settings.database.import', compact('tables', 'supportedFormats', 'importHistory'));
    }

    /**
     * Preview data without importing.
     */
    public function preview(Request $request)
    {
        $request->validate([
            'file' => 'required|file|max:10240', // 10MB
        ]);

        try {
            $file = $request->file('file');
            $format = $this->importService->detectFormat($file);

            $preview = match ($format) {
                'csv' => $this->importService->previewCsv($file),
                'json' => $this->importService->previewJson($file),
                'sql' => ['message' => 'SQL files will execute all statements'],
                'xlsx' => ['message' => 'Excel files require phpoffice/phpspreadsheet package'],
                default => throw new Exception('Unsupported format'),
            };

            return response()->json([
                'success' => true,
                'format' => $format,
                'preview' => $preview,
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
            ], 400);
        }
    }

    /**
     * Process file import.
     */
    public function store(Request $request)
    {
        $request->validate([
            'file' => 'required|file|max:10240', // 10MB
            'target_table' => 'nullable|exists:dynamic_tables,id',
            'has_header' => 'boolean',
        ]);

        try {
            $file = $request->file('file');
            $format = $this->importService->detectFormat($file);

            $import = match ($format) {
                'sql' => $this->importService->importSql($file, Auth::id()),
                'csv' => $this->processCSVImport($request, $file),
                'json' => $this->processJSONImport($request, $file),
                'xlsx' => $this->processExcelImport($request, $file),
                default => throw new Exception('Unsupported format'),
            };

            return redirect()->route('settings.database.import')
                ->with('success', "Import berhasil! {$import->imported_records} dari {$import->total_records} records berhasil diimpor.");
        } catch (Exception $e) {
            return redirect()->route('settings.database.import')
                ->with('error', 'Import gagal: '.$e->getMessage());
        }
    }

    /**
     * Process CSV import.
     */
    protected function processCSVImport(Request $request, $file)
    {
        $request->validate([
            'target_table' => 'required|exists:dynamic_tables,id',
            'has_header' => 'boolean',
        ]);

        return $this->importService->importCsv(
            $file,
            $request->input('target_table'),
            [],
            Auth::id(),
            null,
            $request->boolean('has_header', true)
        );
    }

    /**
     * Process JSON import.
     */
    protected function processJSONImport(Request $request, $file)
    {
        $request->validate([
            'target_table' => 'required|exists:dynamic_tables,id',
        ]);

        return $this->importService->importJson(
            $file,
            $request->input('target_table'),
            Auth::id()
        );
    }

    /**
     * Process Excel import.
     */
    protected function processExcelImport(Request $request, $file)
    {
        $request->validate([
            'target_table' => 'required|exists:dynamic_tables,id',
            'sheet_index' => 'nullable|integer|min:0',
            'has_header' => 'boolean',
        ]);

        return $this->importService->importExcel(
            $file,
            $request->input('target_table'),
            $request->input('sheet_index', 0),
            Auth::id(),
            null,
            $request->boolean('has_header', true)
        );
    }

    /**
     * Show import details.
     */
    public function show(DataImport $import)
    {
        return view('settings.database.import-details', compact('import'));
    }

    /**
     * Get import progress via AJAX.
     */
    public function progress(DataImport $import)
    {
        return response()->json([
            'status' => $import->status,
            'progress' => $import->progress_percentage,
            'imported' => $import->imported_records,
            'total' => $import->total_records,
            'skipped' => $import->skipped_records,
        ]);
    }

    /**
     * Delete import record.
     */
    public function destroy(DataImport $import)
    {
        try {
            $import->delete();

            return redirect()->route('settings.database.import')
                ->with('success', 'Import history berhasil dihapus.');
        } catch (Exception $e) {
            return redirect()->route('settings.database.import')
                ->with('error', 'Gagal menghapus import history.');
        }
    }
}
