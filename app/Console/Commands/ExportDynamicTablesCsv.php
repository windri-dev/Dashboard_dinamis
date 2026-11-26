<?php

namespace App\Console\Commands;

use App\Services\CsvExportService;
use Illuminate\Console\Command;

class ExportDynamicTablesCsv extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'export:dynamic-tables 
                            {--table= : Export specific table only}
                            {--cleanup : Clean up old CSV files (keep last 30 days)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Export all active dynamic tables to CSV files';

    protected $csvExportService;

    public function __construct(CsvExportService $csvExportService)
    {
        parent::__construct();
        $this->csvExportService = $csvExportService;
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('🚀 Starting CSV Export...');
        $this->newLine();

        $startTime = microtime(true);

        // Cleanup old files if requested
        if ($this->option('cleanup')) {
            $this->info('🧹 Cleaning up old CSV files...');
            $deleted = $this->csvExportService->cleanupOldFiles(30);
            $this->info("   Deleted {count($deleted)} old files");
            $this->newLine();
        }

        // Export specific table or all tables
        if ($tableName = $this->option('table')) {
            $results = [$this->csvExportService->exportTable($tableName)];
        } else {
            $results = $this->csvExportService->exportAllTables();
        }

        // Display results
        $this->displayResults($results);

        $totalTime = round(microtime(true) - $startTime, 2);
        $this->newLine();
        $this->info("✅ Export completed in {$totalTime}s");

        return Command::SUCCESS;
    }

    /**
     * Display export results in a table
     */
    protected function displayResults(array $results)
    {
        $tableData = [];
        $successCount = 0;
        $totalRecords = 0;

        foreach ($results as $result) {
            $status = $result['success'] ? '✅' : '❌';
            $records = $result['records'] ?? 0;
            $file = $result['file'] ?? '-';
            $error = $result['error'] ?? '-';

            $tableData[] = [
                'Status' => $status,
                'Table' => $result['table'],
                'Records' => $records,
                'File' => basename($file),
                'Error' => $error,
            ];

            if ($result['success']) {
                $successCount++;
                $totalRecords += $records;
            }
        }

        $this->table(
            ['Status', 'Table', 'Records', 'File', 'Error'],
            $tableData
        );

        $this->newLine();
        $this->info('📊 Summary:');
        $this->info('   Total Tables: '.count($results));
        $this->info("   Successful: {$successCount}");
        $this->info("   Total Records: {$totalRecords}");
    }
}
