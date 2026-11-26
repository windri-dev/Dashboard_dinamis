<?php

namespace Database\Seeders;

use App\Models\ApiEndpoint;
use App\Models\DynamicTable;
use App\Models\TableColumn;
use App\Services\DataGeneratorService;
use App\Services\DynamicTableService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;

class DemoDynamicDataSeeder extends Seeder
{
    protected $tableService;

    protected $generatorService;

    public function __construct(DynamicTableService $tableService, DataGeneratorService $generatorService)
    {
        $this->tableService = $tableService;
        $this->generatorService = $generatorService;
    }

    public function run(): void
    {
        $tableName = 'dyn_inventory';
        $dynamicTable = DynamicTable::where('table_name', $tableName)->first();

        if (! $dynamicTable) {
            $this->command->info("Creating metadata for {$tableName}...");
            $dynamicTable = DynamicTable::create([
                'table_name' => $tableName,
                'name' => 'Inventory Tracking',
                'description' => 'Demo table for inventory management.',
                'permission_key' => 'inventory',
                'is_active' => true,
            ]);
        }

        $connection = $dynamicTable->getConnectionName();

        // Ensure physical table exists
        if (! Schema::connection($connection)->hasTable($tableName)) {
            $this->command->info("Creating physical table {$tableName}...");
            Schema::connection($connection)->create($tableName, function ($table) {
                $table->id();
                $table->timestamps();
            });
        }

        // 3. Define and Add Columns
        $columns = [
            [
                'name' => 'Product Name',
                'column_name' => 'product_name',
                'type' => 'string',
                'is_required' => true,
                'is_searchable' => true,
                'is_sortable' => true,
                'show_in_list' => true,
                'order' => 1,
            ],
            [
                'name' => 'SKU',
                'column_name' => 'sku',
                'type' => 'string',
                'is_required' => true,
                'is_searchable' => true,
                'is_sortable' => true,
                'show_in_list' => true,
                'order' => 2,
            ],
            [
                'name' => 'Category',
                'column_name' => 'category',
                'type' => 'enum',
                'options' => ['values' => ['Electronics', 'Furniture', 'Apparel', 'Food']],
                'is_required' => true,
                'is_searchable' => true,
                'is_sortable' => true,
                'show_in_list' => true,
                'order' => 3,
            ],
            [
                'name' => 'Stock Quantity',
                'column_name' => 'quantity',
                'type' => 'integer',
                'is_required' => true,
                'is_searchable' => false,
                'is_sortable' => true,
                'show_in_list' => true,
                'order' => 4,
            ],
            [
                'name' => 'Unit Price',
                'column_name' => 'price',
                'type' => 'decimal',
                'is_required' => true,
                'is_searchable' => false,
                'is_sortable' => true,
                'show_in_list' => true,
                'order' => 5,
            ],
            [
                'name' => 'Last Restocked',
                'column_name' => 'restocked_at',
                'type' => 'datetime',
                'is_required' => false,
                'is_searchable' => false,
                'is_sortable' => true,
                'show_in_list' => true,
                'order' => 6,
            ],
        ];

        foreach ($columns as $columnData) {
            $columnModel = TableColumn::where('dynamic_table_id', $dynamicTable->id)
                ->where('column_name', $columnData['column_name'])
                ->first();

            if (! $columnModel) {
                try {
                    $this->tableService->addColumn($dynamicTable, $columnData);
                    $this->command->info("Added column {$columnData['column_name']}");
                } catch (\Exception $e) {
                    $this->command->error("Error adding column {$columnData['column_name']}: ".$e->getMessage());
                }
            } else {
                // Ensure physical column exists even if model exists
                if (! Schema::connection($connection)->hasColumn($tableName, $columnData['column_name'])) {
                    try {
                        app(\App\Services\SchemaManagerService::class)->addColumn($connection, $tableName, $columnModel);
                        $this->command->info("Synthesized physical column {$columnData['column_name']}");
                    } catch (\Exception $e) {
                        $this->command->error("Error synthesizing column {$columnData['column_name']}: ".$e->getMessage());
                    }
                }
            }
        }

        // 4. Generate Dummy Data
        $this->command->info("Generating data for {$dynamicTable->table_name}...");
        $result = $this->generatorService->generateData($dynamicTable, 50);

        if ($result['success']) {
            $this->command->info('Successfully generated '.$result['generated_count'].' records.');
        } else {
            $this->command->error('Failed to generate data: '.$result['error']);
        }

        // 5. Register API Endpoint
        ApiEndpoint::firstOrCreate([
            'endpoint' => 'api/v1/'.$dynamicTable->table_name,
            'method' => 'GET',
        ], [
            'name' => 'Inventory API',
            'is_active' => true,
            'slug' => 'inventory-api',
            'table_name' => $dynamicTable->table_name,
            'use_ip_restriction' => false,
            'use_rate_limit' => false,
        ]);
    }
}
