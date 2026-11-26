<?php

namespace App\Domains\DataEngine;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PatternAnalyzer
{
    /**
     * Analyze existing data patterns in the table - ENHANCED SELF-LEARNING
     */
    public function analyzeExistingDataPatterns($table): array
    {
        $patterns = [];

        try {
            // Get comprehensive sample of existing data for learning
            $existingData = DB::connection($table->getConnectionName())->table($table->table_name)
                ->limit(200)
                ->get();

            if ($existingData->isEmpty()) {
                return [];
            }

            Log::info("🧠 SELF-LEARNING: Analyzing {$existingData->count()} records from {$table->table_name}");

            // STEP 1: Individual column pattern analysis
            foreach ($table->activeColumns as $column) {
                $columnName = $column->column_name;
                $columnType = $column->type;

                $values = $existingData->pluck($columnName)->filter()->toArray();

                if (empty($values)) {
                    continue;
                }

                $patterns[$columnName] = $this->universalPatternAnalysis($values, $columnType, $columnName);
            }

            // STEP 2: Cross-column relationship analysis (Simplified for now)
            $patterns['_relationships'] = $this->analyzeCrossColumnRelationships($existingData, $table->activeColumns);

            // STEP 3: Generate adaptive rules (Simplified for now)
            $patterns['_adaptive_rules'] = $this->generateAdaptiveRules($patterns, $existingData);

        } catch (\Exception $e) {
            Log::error('Error in self-learning analysis: '.$e->getMessage());
        }

        return $patterns;
    }

    /**
     * Universal pattern analysis - learns from any data type
     */
    public function universalPatternAnalysis($values, $columnType, $columnName): array
    {
        $pattern = [
            'type' => $columnType,
            'column_name' => $columnName,
            'sample_count' => count($values),
            'learning_confidence' => 0,
        ];

        // 1. FREQUENCY ANALYSIS
        $pattern = array_merge($pattern, $this->analyzeFrequencyDistribution($values));

        // 2. FORMAT PATTERN DETECTION
        if (in_array(strtolower($columnType), ['string', 'varchar', 'text'])) {
            $pattern = array_merge($pattern, $this->analyzeStringFormats($values));
        }

        // 3. NUMERIC PATTERN ANALYSIS
        if (in_array(strtolower($columnType), ['integer', 'decimal', 'float', 'double', 'bigint'])) {
            $pattern = array_merge($pattern, $this->analyzeNumericPatterns($values));
        }

        // 4. TEMPORAL PATTERN ANALYSIS
        if (in_array(strtolower($columnType), ['date', 'datetime', 'timestamp'])) {
            $pattern = array_merge($pattern, $this->analyzeTemporalPatterns($values));
        }

        // 5. CONTENT-AWARE LEARNING
        $pattern = array_merge($pattern, $this->analyzeContentIntelligence($values, $columnName));

        // 6. CALCULATE LEARNING CONFIDENCE
        $pattern['learning_confidence'] = $this->calculateLearningConfidence($pattern, $values);

        return $pattern;
    }

    protected function analyzeFrequencyDistribution($values): array
    {
        $uniqueValues = array_unique($values);
        $valueCounts = array_count_values($values);
        $totalCount = count($values);

        $distribution = [];
        foreach ($valueCounts as $value => $count) {
            $distribution[$value] = [
                'count' => $count,
                'frequency' => round($count / $totalCount, 4),
            ];
        }

        uasort($distribution, fn ($a, $b) => $b['count'] <=> $a['count']);

        $uniqueCount = count($uniqueValues);

        return [
            'unique_count' => $uniqueCount,
            'unique_ratio' => round($uniqueCount / $totalCount, 4),
            'value_distribution' => $distribution,
            'most_common' => array_keys($distribution)[0] ?? null,
        ];
    }

    protected function analyzeStringFormats($values): array
    {
        $lengths = array_map('strlen', $values);

        return [
            'avg_length' => round(array_sum($lengths) / count($lengths), 2),
            'min_length' => min($lengths),
            'max_length' => max($lengths),
        ];
    }

    protected function analyzeNumericPatterns($values): array
    {
        $numericValues = array_map('floatval', $values);

        return [
            'numeric_analysis' => [
                'min' => min($numericValues),
                'max' => max($numericValues),
                'mean' => array_sum($numericValues) / count($numericValues),
            ],
        ];
    }

    protected function analyzeTemporalPatterns($values): array
    {
        $timestamps = [];
        foreach ($values as $value) {
            $ts = strtotime($value);
            if ($ts) {
                $timestamps[] = $ts;
            }
        }

        if (empty($timestamps)) {
            return ['temporal_analysis' => 'invalid_dates'];
        }

        return [
            'temporal_analysis' => [
                'min_date' => date('Y-m-d', min($timestamps)),
                'max_date' => date('Y-m-d', max($timestamps)),
            ],
        ];
    }

    protected function analyzeContentIntelligence($values, $columnName): array
    {
        // Simplified content intelligence for now
        return ['content_intelligence' => ['detected_content_type' => 'unknown']];
    }

    protected function calculateLearningConfidence($pattern, $values): float
    {
        return 0.5; // Placeholder
    }

    protected function analyzeCrossColumnRelationships($data, $columns): array
    {
        return []; // Placeholder
    }

    protected function generateAdaptiveRules($patterns, $data): array
    {
        return []; // Placeholder
    }
}
