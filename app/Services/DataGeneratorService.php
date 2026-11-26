<?php

namespace App\Services;

use App\Domains\DataEngine\BatchProcessor;
use App\Domains\DataEngine\PatternAnalyzer;
use App\Domains\DataEngine\ValueGenerator;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class DataGeneratorService
{
    protected $analyzer;

    protected $generator;

    protected $processor;

    public function __construct(
        PatternAnalyzer $analyzer,
        ValueGenerator $generator,
        BatchProcessor $processor
    ) {
        $this->analyzer = $analyzer;
        $this->generator = $generator;
        $this->processor = $processor;
    }

    /**
     * Generate dummy data for a dynamic table
     */
    public function generateData($table, $recordCount, $batchSize = null, $foreignKeys = [])
    {
        try {
            Log::info("Starting data generation for {$table->table_name}");

            $patterns = $this->analyzer->analyzeExistingDataPatterns($table);
            $batchSize = $this->processor->calculateBatchSize($recordCount, $table->activeColumns->count(), $batchSize);

            $generatedCount = 0;
            $remaining = $recordCount;

            while ($remaining > 0) {
                $currentBatchSize = min($batchSize, $remaining);
                $batchData = [];

                for ($i = 0; $i < $currentBatchSize; $i++) {
                    $record = [];
                    foreach ($table->activeColumns as $column) {
                        $record[$column->column_name] = $this->generator->generateValue($column->toArray(), $patterns);
                    }

                    if ($this->tableHasTimestamps($table)) {
                        $record['created_at'] = now();
                        $record['updated_at'] = now();
                    }

                    $batchData[] = $record;
                }

                $inserted = $this->processor->insertBatched($table->table_name, $batchData, $currentBatchSize, $table->getConnectionName());
                $generatedCount += $inserted;
                $remaining -= $currentBatchSize;
            }

            return ['success' => true, 'generated_count' => $generatedCount];

        } catch (\Exception $e) {
            Log::error('Data generation failed: '.$e->getMessage());

            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Save semi-manual data
     */
    public function saveSemiManualData($table, $manualData = [], $recordCount = 1, $batchSize = null)
    {
        try {
            $patterns = $this->analyzer->analyzeExistingDataPatterns($table);
            $batchSize = $this->processor->calculateBatchSize($recordCount, $table->activeColumns->count(), $batchSize);

            $generatedCount = 0;
            $remaining = $recordCount;

            while ($remaining > 0) {
                $currentBatchSize = min($batchSize, $remaining);
                $batchData = [];

                for ($i = 0; $i < $currentBatchSize; $i++) {
                    $record = $manualData;
                    foreach ($table->activeColumns as $column) {
                        if (! isset($record[$column->column_name])) {
                            $record[$column->column_name] = $this->generator->generateValue($column->toArray(), $patterns);
                        }
                    }

                    if ($this->tableHasTimestamps($table)) {
                        $record['created_at'] = $record['created_at'] ?? now();
                        $record['updated_at'] = $record['updated_at'] ?? now();
                    }

                    $batchData[] = $record;
                }

                $inserted = $this->processor->insertBatched($table->table_name, $batchData, $currentBatchSize, $table->getConnectionName());
                $generatedCount += $inserted;
                $remaining -= $currentBatchSize;
            }

            return ['success' => true, 'generated_count' => $generatedCount];

        } catch (\Exception $e) {
            Log::error('Semi-manual data save failed: '.$e->getMessage());

            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    protected function tableHasTimestamps($table)
    {
        return Schema::connection($table->getConnectionName())->hasColumns($table->table_name, ['created_at', 'updated_at']);
    }

    // Legacy method wrappers for compatibility
    public function generateDataFromSample($table, $recordCount)
    {
        return $this->generateData($table, $recordCount);
    }

    public function generateSemiManualData($table, $manualData = [], $recordCount = 1)
    {
        return $this->saveSemiManualData($table, $manualData, $recordCount);
    }

    public function generateTestData($table, $recordCount = 1)
    {
        return [];
    }
}
