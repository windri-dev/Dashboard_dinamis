<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreDynamicTableRequest;
use App\Http\Requests\StoreTableColumnRequest;
use App\Http\Requests\UpdateDynamicTableRequest;
use App\Http\Requests\UpdateTableColumnRequest;
use App\Models\DatabaseConnection;
use App\Models\DynamicTable;
use App\Models\TableColumn;
use App\Services\DynamicTableService;
use App\Services\SchemaManagerService;
use Illuminate\Routing\Controller;

class DynamicTableController extends Controller
{
    protected $tableService;

    protected $schemaManager;

    public function __construct(DynamicTableService $tableService, SchemaManagerService $schemaManager)
    {
        $this->tableService = $tableService;
        $this->schemaManager = $schemaManager;
    }

    public function index()
    {
        $tables = DynamicTable::with(['columns', 'menuItems'])->get();

        return view('settings.dynamic-tables.index', compact('tables'));
    }

    public function create()
    {
        $connections = DatabaseConnection::where('is_active', true)->get();

        return view('settings.dynamic-tables.create', compact('connections'));
    }

    public function store(StoreDynamicTableRequest $request)
    {
        try {
            $data = $request->validated();
            if ($request->input('creation_mode') === 'existing') {
                $this->tableService->registerExistingTable($data);
                $message = 'Tabel eksisting berhasil didaftarkan';
            } else {
                $this->tableService->createTable($data);
                $message = 'Tabel baru berhasil dibuat';
            }

            return redirect()->route('settings.dynamic-tables.index')
                ->with('success', $message);
        } catch (\Exception $e) {
            return redirect()->route('settings.dynamic-tables.index')
                ->with('error', 'Gagal memproses tabel: '.$e->getMessage());
        }
    }

    /**
     * Fetch existing tables from a connection (AJAX)
     */
    public function fetchExistingTables(\Illuminate\Http\Request $request)
    {
        $connectionId = $request->query('connection_id');
        if (! $connectionId) {
            return response()->json(['success' => false, 'message' => 'Connection ID is required']);
        }

        try {
            $dbConnection = DatabaseConnection::findOrFail($connectionId);
            $connName = $dbConnection->setAsActive();
            $tablesMetadata = $this->schemaManager->listTables($connName);

            // Extract only table names (Laravel 11 returns metadata objects)
            $tables = array_map(function ($table) {
                return is_array($table) ? $table['name'] : (is_object($table) ? $table->name : $table);
            }, $tablesMetadata);

            // Filter out internal/system tables or already registered tables
            $registeredTables = DynamicTable::where('database_connection_id', $connectionId)
                ->pluck('table_name')
                ->toArray();

            $availableTables = array_diff($tables, $registeredTables);

            return response()->json([
                'success' => true,
                'tables' => array_values($availableTables),
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    public function show(DynamicTable $dynamicTable)
    {
        $dynamicTable->load(['columns', 'menuItems']);

        return view('settings.dynamic-tables.show', compact('dynamicTable'));
    }

    public function edit(DynamicTable $dynamicTable)
    {
        $connections = DatabaseConnection::where('is_active', true)->get();

        return view('settings.dynamic-tables.edit', compact('dynamicTable', 'connections'));
    }

    public function update(UpdateDynamicTableRequest $request, DynamicTable $dynamicTable)
    {
        $dynamicTable->update($request->validated());

        return redirect()->route('settings.dynamic-tables.index')
            ->with('success', 'Tabel berhasil diperbarui');
    }

    public function destroy(DynamicTable $dynamicTable)
    {
        try {
            $this->tableService->deleteTable($dynamicTable);

            return redirect()->route('settings.dynamic-tables.index')
                ->with('success', 'Tabel berhasil dihapus');
        } catch (\Exception $e) {
            return redirect()->route('settings.dynamic-tables.index')
                ->with('error', 'Gagal menghapus tabel: '.$e->getMessage());
        }
    }

    public function columns(DynamicTable $dynamicTable)
    {
        $dynamicTable->load('columns');

        return view('settings.dynamic-tables.columns', compact('dynamicTable'));
    }

    public function storeColumn(StoreTableColumnRequest $request, DynamicTable $dynamicTable)
    {
        try {
            $columnName = $request->input('column_name') ?: \Illuminate\Support\Str::snake(\Illuminate\Support\Str::slug($request->input('name'), '_'));

            // Check if column name already exists
            $exists = TableColumn::where('dynamic_table_id', $dynamicTable->id)
                ->where('column_name', $columnName)
                ->exists();

            if ($exists) {
                return back()->with('error', 'Nama kolom sudah ada di tabel ini');
            }

            $this->tableService->addColumn($dynamicTable, $request->validated());

            return back()->with('success', 'Kolom berhasil ditambahkan');
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal menambah kolom: '.$e->getMessage());
        }
    }

    public function updateColumn(UpdateTableColumnRequest $request, TableColumn $column)
    {
        try {
            $this->tableService->updateColumn($column, $request->validated());

            return back()->with('success', 'Kolom berhasil diperbarui');
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal memperbarui kolom: '.$e->getMessage());
        }
    }

    public function destroyColumn(TableColumn $column)
    {
        try {
            $this->tableService->removeColumn($column);

            return back()->with('success', 'Kolom berhasil dihapus');
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal menghapus kolom: '.$e->getMessage());
        }
    }
}
