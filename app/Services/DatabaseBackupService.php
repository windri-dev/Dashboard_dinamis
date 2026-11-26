<?php

namespace App\Services;

use App\Models\BackupMetadata;
use App\Models\BackupRestoreHistory;
use Exception;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class DatabaseBackupService
{
    /**
     * Generate a full SQL dump of the database.
     *
     * @param  string|null  $databaseConnection  Name of database connection to backup
     * @return string Path to the generated backup file
     */
    public function generateBackup($databaseConnection = null)
    {
        $connection = $databaseConnection ? DB::connection($databaseConnection) : DB::connection();
        $databaseName = $connection->getDatabaseName();

        $tables = $connection->select('SHOW TABLES');
        $tablesKey = "Tables_in_{$databaseName}";

        $sqlDump = $this->generateSqlDump($tables, $tablesKey, $databaseName, $connection);

        $filename = 'backup_'.date('Y-m-d_H-i-s').'.sql';
        $path = 'backups/'.$filename;

        Storage::disk('local')->put($path, $sqlDump);

        return $path;
    }

    /**
     * Generate a selective backup (specific tables only).
     *
     * @param  array  $tableNames  Array of table names to backup
     * @param  string  $backupName  Name/description for the backup
     * @param  string|null  $databaseConnection  Connection name
     * @return array ['path' => string, 'metadata' => BackupMetadata]
     */
    public function generateSelectiveBackup(array $tableNames, string $backupName, $databaseConnection = null)
    {
        $connection = $databaseConnection ? DB::connection($databaseConnection) : DB::connection();
        $databaseName = $connection->getDatabaseName();

        // Validate table names
        $allTables = collect($connection->select('SHOW TABLES'))
            ->map(function ($table) {
                $tableArray = (array) $table;

                return $tableArray[array_key_first($tableArray)];
            })
            ->flatten()
            ->toArray();

        $validTables = array_filter($tableNames, fn ($t) => in_array($t, $allTables));

        if (empty($validTables)) {
            throw new Exception('No valid tables selected for backup');
        }

        $sqlDump = "-- =========================================================\n";
        $sqlDump .= "-- Laravel Selective Database Backup\n";
        $sqlDump .= "-- =========================================================\n";
        $sqlDump .= "-- Database: {$databaseName}\n";
        $sqlDump .= "-- Backup Name: {$backupName}\n";
        $sqlDump .= "-- Backup Type: selective\n";
        $sqlDump .= '-- Date: '.date('Y-m-d H:i:s')."\n";
        $sqlDump .= '-- Tables: '.implode(', ', $validTables)."\n";
        $sqlDump .= "-- =========================================================\n\n";
        $sqlDump .= "SET FOREIGN_KEY_CHECKS=0;\n\n";

        foreach ($validTables as $tableName) {
            // Get table structure
            $sqlDump .= "-- Table structure for table `{$tableName}`\n";
            $sqlDump .= "DROP TABLE IF EXISTS `{$tableName}`;\n";
            $createTable = $connection->select("SHOW CREATE TABLE `{$tableName}`")[0]->{'Create Table'};
            $sqlDump .= $createTable.";\n\n";

            // Get table data
            $sqlDump .= "-- Dumping data for table `{$tableName}`\n";

            $firstColumn = Schema::connection($databaseConnection)->getColumnListing($tableName)[0] ?? null;
            $query = $connection->table($tableName);
            if ($firstColumn) {
                $query->orderBy($firstColumn);
            }

            $query->chunk(500, function ($rows) use (&$sqlDump, $tableName) {
                if ($rows->count() > 0) {
                    $sqlDump .= "INSERT INTO `{$tableName}` VALUES \n";

                    $insertValues = [];
                    foreach ($rows as $row) {
                        $values = [];
                        foreach ((array) $row as $value) {
                            if (is_null($value)) {
                                $values[] = 'NULL';
                            } elseif (is_numeric($value)) {
                                $values[] = $value;
                            } else {
                                $values[] = "'".addslashes($value)."'";
                            }
                        }
                        $insertValues[] = '('.implode(', ', $values).')';
                    }

                    $sqlDump .= implode(",\n", $insertValues).";\n";
                }
            });

            $sqlDump .= "\n";
        }

        $sqlDump .= "SET FOREIGN_KEY_CHECKS=1;\n";

        $filename = 'backup_selective_'.date('Y-m-d_H-i-s').'.sql';
        $path = 'backups/'.$filename;

        Storage::disk('local')->put($path, $sqlDump);

        // Store metadata
        $metadata = BackupMetadata::create([
            'name' => $backupName,
            'filename' => $filename,
            'database_name' => $databaseName,
            'database_connection_id' => null,
            'backup_type' => 'selective',
            'tables_included' => $validTables,
            'file_size' => Storage::disk('local')->size($path),
            'status' => 'valid',
            'backed_up_at' => now(),
        ]);

        return [
            'path' => $path,
            'metadata' => $metadata,
        ];
    }

    /**
     * Restore database from backup file.
     *
     * @param  string  $backupFilePath  Path to backup SQL file
     * @param  string|null  $targetConnection  Target database connection
     * @param  int|null  $userId  User performing restore
     * @return array ['status' => bool, 'message' => string, 'history' => BackupRestoreHistory]
     */
    public function restoreFromBackup(string $backupFilePath, $backupMetadataId, $targetConnection = null, $userId = null)
    {
        $startTime = microtime(true);
        $backup = BackupMetadata::find($backupMetadataId);

        if (! $backup) {
            throw new Exception('Backup metadata not found');
        }

        if (! Storage::disk('local')->exists($backupFilePath)) {
            throw new Exception('Backup file not found');
        }

        try {
            // Validate SQL file
            $this->validateBackupFile($backupFilePath);

            $connection = $targetConnection ? DB::connection($targetConnection) : DB::connection();
            $sqlContent = Storage::disk('local')->get($backupFilePath);

            // Split SQL into individual statements
            $statements = $this->parseSqlStatements($sqlContent);
            $rowsAffected = 0;

            foreach ($statements as $statement) {
                if (trim($statement)) {
                    $connection->statement($statement);
                }
            }

            $duration = microtime(true) - $startTime;

            // Record restore history
            $history = BackupRestoreHistory::create([
                'backup_metadata_id' => $backupMetadataId,
                'restored_to_database_connection_id' => null,
                'restored_by_user_id' => $userId,
                'status' => 'success',
                'rows_affected' => $rowsAffected,
                'duration_seconds' => number_format($duration, 2),
                'restored_at' => now(),
            ]);

            return [
                'status' => true,
                'message' => 'Database restored successfully',
                'history' => $history,
            ];
        } catch (Exception $e) {
            $duration = microtime(true) - $startTime;

            // Record failed restore
            $history = BackupRestoreHistory::create([
                'backup_metadata_id' => $backupMetadataId,
                'restored_to_database_connection_id' => null,
                'restored_by_user_id' => $userId,
                'status' => 'failed',
                'error_message' => $e->getMessage(),
                'duration_seconds' => number_format($duration, 2),
                'restored_at' => now(),
            ]);

            return [
                'status' => false,
                'message' => 'Restore failed: '.$e->getMessage(),
                'history' => $history,
            ];
        }
    }

    /**
     * Validate backup file before restore.
     *
     * @param  string  $filePath  Path to backup file
     *
     * @throws Exception
     */
    public function validateBackupFile(string $filePath): bool
    {
        $content = Storage::disk('local')->get($filePath);

        // Check for valid SQL header
        if (! str_contains($content, 'CREATE TABLE') && ! str_contains($content, 'INSERT INTO')) {
            throw new Exception('Invalid SQL backup file format');
        }

        // Check for SQL syntax errors (basic validation)
        $statements = $this->parseSqlStatements($content);

        if (empty($statements)) {
            throw new Exception('No valid SQL statements found in backup');
        }

        return true;
    }

    /**
     * Parse SQL file into individual statements.
     *
     * @param  string  $sqlContent  SQL file content
     * @return array Array of SQL statements
     */
    protected function parseSqlStatements(string $sqlContent): array
    {
        $statements = [];
        $statement = '';

        $lines = explode("\n", $sqlContent);

        foreach ($lines as $line) {
            // Skip comments
            if (str_starts_with(trim($line), '--')) {
                continue;
            }

            $statement .= $line."\n";

            // Check for statement end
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
     * Generate SQL dump for tables.
     *
     * @param  array  $tables  Tables to dump
     * @param  string  $tablesKey  Key for table names
     * @param  string  $databaseName  Database name
     * @param  object  $connection  Database connection
     * @return string SQL dump content
     */
    protected function generateSqlDump($tables, $tablesKey, $databaseName, $connection): string
    {
        $sqlDump = "-- =========================================================\n";
        $sqlDump .= "-- Laravel Full Database Backup\n";
        $sqlDump .= "-- =========================================================\n";
        $sqlDump .= "-- Database: {$databaseName}\n";
        $sqlDump .= "-- Backup Type: full\n";
        $sqlDump .= '-- Date: '.date('Y-m-d H:i:s')."\n";
        $sqlDump .= "-- =========================================================\n\n";
        $sqlDump .= "SET FOREIGN_KEY_CHECKS=0;\n\n";

        foreach ($tables as $table) {
            $tableName = $table->$tablesKey;

            // Structure
            $sqlDump .= "-- Table structure for table `{$tableName}`\n";
            $sqlDump .= "DROP TABLE IF EXISTS `{$tableName}`;\n";
            $createTable = $connection->select("SHOW CREATE TABLE `{$tableName}`")[0]->{'Create Table'};
            $sqlDump .= $createTable.";\n\n";

            // Data
            $sqlDump .= "-- Dumping data for table `{$tableName}`\n";

            $firstColumn = Schema::connection($connection->getName())->getColumnListing($tableName)[0] ?? null;
            $query = $connection->table($tableName);
            if ($firstColumn) {
                $query->orderBy($firstColumn);
            }

            $query->chunk(500, function ($rows) use (&$sqlDump, $tableName) {
                if ($rows->count() > 0) {
                    $sqlDump .= "INSERT INTO `{$tableName}` VALUES \n";

                    $insertValues = [];
                    foreach ($rows as $row) {
                        $values = [];
                        foreach ((array) $row as $value) {
                            if (is_null($value)) {
                                $values[] = 'NULL';
                            } elseif (is_numeric($value)) {
                                $values[] = $value;
                            } else {
                                $values[] = "'".addslashes($value)."'";
                            }
                        }
                        $insertValues[] = '('.implode(', ', $values).')';
                    }

                    $sqlDump .= implode(",\n", $insertValues).";\n";
                }
            });

            $sqlDump .= "\n";
        }

        $sqlDump .= "SET FOREIGN_KEY_CHECKS=1;\n";

        return $sqlDump;
    }

    /**
     * List all backup files.
     */
    public function listBackups()
    {
        $files = Storage::disk('local')->files('backups');
        $backups = [];

        foreach ($files as $file) {
            if (pathinfo($file, PATHINFO_EXTENSION) === 'sql') {
                $backups[] = [
                    'filename' => basename($file),
                    'path' => $file,
                    'size' => Storage::disk('local')->size($file),
                    'created_at' => date('Y-m-d H:i:s', Storage::disk('local')->lastModified($file)),
                ];
            }
        }

        // Sort by date descending
        usort($backups, fn ($a, $b) => strcmp($b['created_at'], $a['created_at']));

        return $backups;
    }
}
