<?php

namespace App\Services;

use App\Models\DataImport;
use App\Models\DynamicTable;
use Exception;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;

class DatabaseImportService
{
    protected $supportedFormats = ['sql', 'csv', 'json', 'xlsx'];

    // Security: Whitelist allowed SQL commands
    protected $ALLOWED_STATEMENTS = ['INSERT', 'UPDATE', 'SELECT', 'WITH'];

    protected $FORBIDDEN_KEYWORDS = ['DROP', 'DELETE', 'TRUNCATE', 'ALTER', 'CREATE', 'GRANT', 'EXEC', 'EXECUTE'];

    /**
     * Validate SQL statement for safety.
     * Only allow INSERT, UPDATE, SELECT statements.
     * Block DROP, DELETE, ALTER, CREATE, GRANT.
     */
    private function validateSqlStatement(string $statement): bool
    {
        $trimmed = trim($statement);
        if (! $trimmed) {
            return false;
        }

        $firstKeyword = strtoupper(explode(' ', $trimmed)[0]);

        if (! in_array($firstKeyword, $this->ALLOWED_STATEMENTS)) {
            return false;
        }

        foreach ($this->FORBIDDEN_KEYWORDS as $forbidden) {
            if (stripos($trimmed, $forbidden) !== false) {
                return false;
            }
        }

        return true;
    }

    /**
     * Detect file format from extension.
     */
    public function detectFormat(UploadedFile $file): string
    {
        $extension = strtolower($file->getClientOriginalExtension());

        if (! in_array($extension, $this->supportedFormats)) {
            throw new Exception('Unsupported file format. Supported: '.implode(', ', $this->supportedFormats));
        }

        return $extension;
    }

    /**
     * Import SQL file directly.
     */
    public function importSql(UploadedFile $file, ?int $userId = null, ?string $targetConnection = null): DataImport
    {
        $startTime = microtime(true);

        try {
            $content = file_get_contents($file->getRealPath());

            // Parse SQL statements
            $statements = $this->parseSqlStatements($content);
            $totalStatements = count($statements);

            // Create import record
            $import = DataImport::create([
                'dynamic_table_id' => null,
                'imported_by_user_id' => $userId,
                'file_format' => 'sql',
                'original_filename' => $file->getClientOriginalName(),
                'status' => 'in_progress',
                'total_records' => $totalStatements,
            ]);

            $connection = $targetConnection ? DB::connection($targetConnection) : DB::connection();
            $executed = 0;

            // Execute statements
            foreach ($statements as $index => $statement) {
                $trimmed = trim($statement);
                if (! $trimmed) {
                    continue;
                }

                // Security: Validate statement before execution
                if (! $this->validateSqlStatement($statement)) {
                    $import->addError('Line '.($index + 1).': SQL statement not allowed. Only INSERT, UPDATE, SELECT permitted.');
                    $import->increment('skipped_records');

                    continue;
                }

                try {
                    $connection->statement($statement);
                    $executed++;

                    // Update progress
                    $import->updateProgress($executed, $totalStatements, ($executed / $totalStatements) * 100);
                } catch (Exception $e) {
                    $import->addError('Line '.($index + 1).': '.$e->getMessage());
                    $import->increment('skipped_records');
                }
            }

            $duration = microtime(true) - $startTime;
            $import->markComplete(intval($duration));

            return $import;
        } catch (Exception $e) {
            $duration = microtime(true) - $startTime;
            $import->markFailed($e->getMessage());
            throw $e;
        }
    }

    /**
     * Import CSV file into specified table.
     */
    public function importCsv(
        UploadedFile $file,
        int $dynamicTableId,
        array $columnMapping = [],
        ?int $userId = null,
        ?string $targetConnection = null,
        bool $hasHeader = true
    ): DataImport {
        $startTime = microtime(true);

        try {
            $table = DynamicTable::findOrFail($dynamicTableId);
            $connection = $targetConnection ? DB::connection($targetConnection) : DB::connection();

            // Parse CSV
            $rows = $this->parseCsv($file->getRealPath(), $hasHeader);
            $totalRows = count($rows);

            if ($totalRows === 0) {
                throw new Exception('CSV file is empty');
            }

            // Create import record
            $import = DataImport::create([
                'dynamic_table_id' => $dynamicTableId,
                'imported_by_user_id' => $userId,
                'file_format' => 'csv',
                'original_filename' => $file->getClientOriginalName(),
                'status' => 'in_progress',
                'total_records' => $totalRows,
                'column_mapping' => $columnMapping,
            ]);

            $tableName = $table->table_name;
            $imported = 0;

            DB::transaction(function () use ($connection, $tableName, $rows, $import, &$imported, $hasHeader) {
                foreach ($rows as $index => $row) {
                    // Skip header row if present
                    if ($index === 0 && $hasHeader) {
                        continue;
                    }

                    try {
                        $connection->table($tableName)->insert((array) $row);
                        $imported++;

                        // Update progress
                        $import->updateProgress($imported, $import->total_records - 1);
                    } catch (Exception $e) {
                        $import->increment('skipped_records');
                    }
                }
            });

            $duration = microtime(true) - $startTime;
            $import->markComplete(intval($duration));

            return $import;
        } catch (Exception $e) {
            $duration = microtime(true) - $startTime;
            $import->markFailed($e->getMessage());
            throw $e;
        }
    }

    /**
     * Import JSON file into specified table.
     */
    public function importJson(
        UploadedFile $file,
        int $dynamicTableId,
        ?int $userId = null,
        ?string $targetConnection = null
    ): DataImport {
        $startTime = microtime(true);

        try {
            $table = DynamicTable::findOrFail($dynamicTableId);
            $connection = $targetConnection ? DB::connection($targetConnection) : DB::connection();

            // Parse JSON
            $content = file_get_contents($file->getRealPath());
            $data = json_decode($content, true);

            if (! is_array($data)) {
                throw new Exception('JSON must contain an array of objects');
            }

            $totalRecords = count($data);

            if ($totalRecords === 0) {
                throw new Exception('JSON file contains no records');
            }

            // Create import record
            $import = DataImport::create([
                'dynamic_table_id' => $dynamicTableId,
                'imported_by_user_id' => $userId,
                'file_format' => 'json',
                'original_filename' => $file->getClientOriginalName(),
                'status' => 'in_progress',
                'total_records' => $totalRecords,
            ]);

            $tableName = $table->table_name;
            $imported = 0;

            DB::transaction(function () use ($connection, $tableName, $data, $import, &$imported) {
                foreach ($data as $row) {
                    try {
                        $connection->table($tableName)->insert((array) $row);
                        $imported++;

                        // Update progress
                        $import->updateProgress($imported, $import->total_records, ($imported / $import->total_records) * 100);
                    } catch (Exception $e) {
                        $import->increment('skipped_records');
                    }
                }
            });

            $duration = microtime(true) - $startTime;
            $import->markComplete(intval($duration));

            return $import;
        } catch (Exception $e) {
            $duration = microtime(true) - $startTime;
            $import->markFailed($e->getMessage());
            throw $e;
        }
    }

    /**
     * Import Excel (.xlsx) file.
     */
    public function importExcel(
        UploadedFile $file,
        int $dynamicTableId,
        int $sheetIndex = 0,
        ?int $userId = null,
        ?string $targetConnection = null,
        bool $hasHeader = true
    ): DataImport {
        $startTime = microtime(true);

        try {
            // Check if phpoffice/phpspreadsheet is installed
            if (! class_exists(IOFactory::class)) {
                throw new Exception('Excel support requires phpoffice/phpspreadsheet package. Install with: composer require phpoffice/phpspreadsheet');
            }

            $table = DynamicTable::findOrFail($dynamicTableId);
            $connection = $targetConnection ? DB::connection($targetConnection) : DB::connection();

            // Load spreadsheet
            $spreadsheet = IOFactory::load($file->getRealPath());
            $worksheet = $spreadsheet->getSheet($sheetIndex);
            $rows = $worksheet->toArray();

            if (empty($rows)) {
                throw new Exception('Excel sheet is empty');
            }

            $totalRows = count($rows);

            // Create import record
            $import = DataImport::create([
                'dynamic_table_id' => $dynamicTableId,
                'imported_by_user_id' => $userId,
                'file_format' => 'xlsx',
                'original_filename' => $file->getClientOriginalName(),
                'status' => 'in_progress',
                'total_records' => $totalRows,
            ]);

            $tableName = $table->table_name;
            $imported = 0;
            $headers = $hasHeader ? array_shift($rows) : null;

            DB::transaction(function () use ($connection, $tableName, $rows, $headers, $import, &$imported) {
                foreach ($rows as $row) {
                    try {
                        $data = [];

                        if ($headers) {
                            foreach ($headers as $index => $header) {
                                $data[$header] = $row[$index] ?? null;
                            }
                        } else {
                            $data = $row;
                        }

                        $connection->table($tableName)->insert($data);
                        $imported++;

                        // Update progress
                        $import->updateProgress($imported, count($rows));
                    } catch (Exception $e) {
                        $import->increment('skipped_records');
                    }
                }
            });

            $duration = microtime(true) - $startTime;
            $import->markComplete(intval($duration));

            return $import;
        } catch (Exception $e) {
            $duration = microtime(true) - $startTime;
            $import->markFailed($e->getMessage());
            throw $e;
        }
    }

    /**
     * Preview CSV data without importing.
     */
    public function previewCsv(UploadedFile $file, bool $hasHeader = true, int $limit = 5): array
    {
        $rows = $this->parseCsv($file->getRealPath(), $hasHeader);

        return [
            'headers' => $hasHeader && ! empty($rows) ? array_keys((array) $rows[0]) : [],
            'preview' => array_slice($rows, 0, $limit),
            'total_rows' => count($rows),
        ];
    }

    /**
     * Preview JSON data without importing.
     */
    public function previewJson(UploadedFile $file, int $limit = 5): array
    {
        $content = file_get_contents($file->getRealPath());
        $data = json_decode($content, true);

        if (! is_array($data)) {
            throw new Exception('JSON must contain an array');
        }

        return [
            'headers' => ! empty($data) ? array_keys($data[0]) : [],
            'preview' => array_slice($data, 0, $limit),
            'total_rows' => count($data),
        ];
    }

    /**
     * Parse CSV file into array.
     */
    protected function parseCsv(string $filePath, bool $hasHeader = true): array
    {
        $rows = [];
        $headers = null;

        if (($handle = fopen($filePath, 'r')) !== false) {
            while (($data = fgetcsv($handle, 1000, ',')) !== false) {
                if ($hasHeader && $headers === null) {
                    $headers = $data;

                    continue;
                }

                if ($headers) {
                    $row = [];
                    foreach ($headers as $index => $header) {
                        $row[$header] = $data[$index] ?? null;
                    }
                    $rows[] = (object) $row;
                } else {
                    $rows[] = (object) array_combine(
                        array_map(fn ($i) => 'column_'.($i + 1), range(0, count($data) - 1)),
                        $data
                    );
                }
            }
            fclose($handle);
        }

        return $rows;
    }

    /**
     * Parse SQL file into statements.
     */
    protected function parseSqlStatements(string $sqlContent): array
    {
        $statements = [];
        $statement = '';

        $lines = explode("\n", $sqlContent);

        foreach ($lines as $line) {
            // Skip comments
            if (str_starts_with(trim($line), '--') || str_starts_with(trim($line), '/*')) {
                continue;
            }

            $statement .= $line."\n";

            if (str_ends_with(trim($line), ';')) {
                $trimmed = trim($statement);
                if ($trimmed && ! str_starts_with($trimmed, '--')) {
                    $statements[] = $trimmed;
                }
                $statement = '';
            }
        }

        return $statements;
    }

    /**
     * Get supported formats.
     */
    public function getSupportedFormats(): array
    {
        return $this->supportedFormats;
    }
}
