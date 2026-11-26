<?php

namespace App\Domains\DataEngine;

use Illuminate\Support\Facades\DB;

class BatchProcessor
{
    /**
     * Calculate optimal batch size
     */
    public function calculateBatchSize(int $recordCount, int $columnCount, ?int $manualBatchSize = null): int
    {
        if ($manualBatchSize && $manualBatchSize > 0) {
            return $manualBatchSize;
        }

        $memoryLimit = ini_get('memory_limit');
        $memoryLimitBytes = $this->parseMemoryLimit($memoryLimit);

        $baseComplexity = $columnCount * 50;
        $availableMemory = $memoryLimitBytes * 0.7;
        $theoreticalMax = (int) ($availableMemory / $baseComplexity);

        return $this->applySizingRules($recordCount, $theoreticalMax, $columnCount);
    }

    protected function parseMemoryLimit($limit): int
    {
        $limit = strtolower(trim($limit));
        $unit = substr($limit, -1);
        $size = (int) $limit;

        return match ($unit) {
            'g' => $size * 1024 * 1024 * 1024,
            'm' => $size * 1024 * 1024,
            'k' => $size * 1024,
            default => (int) $limit,
        };
    }

    protected function applySizingRules($recordCount, $theoreticalMax, $columnCount): int
    {
        if ($recordCount <= 100) {
            return $recordCount;
        }

        if ($columnCount > 20) {
            $optimal = min($theoreticalMax, 500);
        } elseif ($columnCount > 10) {
            $optimal = min($theoreticalMax, 1000);
        } else {
            $optimal = min($theoreticalMax, 2000);
        }

        if ($recordCount > 10000) {
            $optimal = min($optimal, (int) ($recordCount * 0.1));
        }

        return max(10, $optimal);
    }

    /**
     * Insert data in batches
     */
    public function insertBatched(string $tableName, array $data, int $batchSize, ?string $connectionName = null): int
    {
        $insertedCount = 0;
        $chunks = array_chunk($data, $batchSize);

        foreach ($chunks as $chunk) {
            $query = $connectionName ? DB::connection($connectionName)->table($tableName) : DB::table($tableName);
            $query->insert($chunk);
            $insertedCount += count($chunk);
        }

        return $insertedCount;
    }
}
