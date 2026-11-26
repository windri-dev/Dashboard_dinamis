<?php

namespace App\Services;

use App\Models\BackupMetadata;
use App\Models\BackupSchedule;
use Exception;
use Illuminate\Support\Facades\Log;

class BackupScheduleService
{
    protected DatabaseBackupService $backupService;

    public function __construct(DatabaseBackupService $backupService)
    {
        $this->backupService = $backupService;
    }

    /**
     * Execute all scheduled backups that are due.
     */
    public function executeScheduledBackups(): void
    {
        $schedules = BackupSchedule::where('is_active', true)->get();

        foreach ($schedules as $schedule) {
            try {
                if ($schedule->shouldRunNow()) {
                    $this->executeBackupSchedule($schedule);
                }
            } catch (Exception $e) {
                Log::error('Backup schedule failed', [
                    'schedule_id' => $schedule->id,
                    'error' => $e->getMessage(),
                ]);

                $schedule->update([
                    'last_run_status' => 'Failed: '.$e->getMessage(),
                    'last_run_at' => now(),
                ]);
            }
        }
    }

    /**
     * Execute a specific backup schedule.
     */
    public function executeBackupSchedule(BackupSchedule $schedule): void
    {
        try {
            $databaseConnection = $schedule->database_connection_id
                ? 'dynamic_'.$schedule->database_connection_id
                : null;

            if ($schedule->backup_type === 'full') {
                // Full backup
                $path = $this->backupService->generateBackup($databaseConnection);

                $backup = BackupMetadata::create([
                    'name' => $schedule->name.' ('.now()->format('Y-m-d H:i:s').')',
                    'filename' => basename($path),
                    'database_name' => $schedule->databaseConnection?->database ?? config('database.connections.mysql.database'),
                    'database_connection_id' => $schedule->database_connection_id,
                    'backup_type' => 'full',
                    'file_size' => \Illuminate\Support\Facades\Storage::disk('local')->size($path),
                    'status' => 'valid',
                    'backed_up_at' => now(),
                ]);
            } else {
                // Selective backup
                if (empty($schedule->tables_to_backup)) {
                    throw new Exception('No tables selected for selective backup');
                }

                $result = $this->backupService->generateSelectiveBackup(
                    $schedule->tables_to_backup,
                    $schedule->name.' ('.now()->format('Y-m-d H:i:s').')',
                    $databaseConnection
                );

                $backup = $result['metadata'];
            }

            // Cleanup old backups if specified
            if ($schedule->keep_last_backups > 0) {
                $this->cleanupOldBackups($schedule, $schedule->keep_last_backups);
            }

            // Update schedule
            $schedule->update([
                'last_run_at' => now(),
                'last_run_status' => 'Success',
            ]);

            Log::info('Backup schedule executed successfully', [
                'schedule_id' => $schedule->id,
                'backup_id' => $backup->id,
            ]);
        } catch (Exception $e) {
            $schedule->update([
                'last_run_at' => now(),
                'last_run_status' => 'Failed: '.$e->getMessage(),
            ]);

            throw $e;
        }
    }

    /**
     * Cleanup old backups keeping only the latest N backups.
     */
    protected function cleanupOldBackups(BackupSchedule $schedule, int $keepCount): void
    {
        $backups = BackupMetadata::where('database_connection_id', $schedule->database_connection_id)
            ->orderBy('backed_up_at', 'desc')
            ->get();

        $toDelete = $backups->slice($keepCount);

        foreach ($toDelete as $backup) {
            try {
                $path = 'backups/'.$backup->filename;
                if (\Illuminate\Support\Facades\Storage::disk('local')->exists($path)) {
                    \Illuminate\Support\Facades\Storage::disk('local')->delete($path);
                }
                $backup->delete();
            } catch (Exception $e) {
                Log::warning('Failed to cleanup backup', [
                    'backup_id' => $backup->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }

    /**
     * Create a new backup schedule.
     */
    public function createSchedule(array $data): BackupSchedule
    {
        // Validate time format
        if (! preg_match('/^\d{2}:\d{2}$/', $data['time'])) {
            throw new Exception('Invalid time format. Use HH:MM');
        }

        // Validate frequency-specific fields
        if ($data['frequency'] === 'weekly' && (! isset($data['day_of_week']) || $data['day_of_week'] < 0 || $data['day_of_week'] > 6)) {
            throw new Exception('Invalid day of week');
        }

        if ($data['frequency'] === 'monthly' && (! isset($data['day_of_month']) || $data['day_of_month'] < 1 || $data['day_of_month'] > 31)) {
            throw new Exception('Invalid day of month');
        }

        return BackupSchedule::create($data);
    }

    /**
     * Update a backup schedule.
     */
    public function updateSchedule(BackupSchedule $schedule, array $data): BackupSchedule
    {
        // Validate time format
        if (! preg_match('/^\d{2}:\d{2}$/', $data['time'])) {
            throw new Exception('Invalid time format. Use HH:MM');
        }

        $schedule->update($data);

        return $schedule;
    }

    /**
     * Delete a backup schedule.
     */
    public function deleteSchedule(BackupSchedule $schedule): bool
    {
        return $schedule->delete();
    }

    /**
     * Toggle schedule active status.
     */
    public function toggleSchedule(BackupSchedule $schedule): BackupSchedule
    {
        $schedule->update(['is_active' => ! $schedule->is_active]);

        return $schedule;
    }

    /**
     * Get schedule execution history.
     */
    public function getScheduleHistory(BackupSchedule $schedule, int $limit = 10)
    {
        return $schedule->backups()
            ->orderBy('backed_up_at', 'desc')
            ->limit($limit)
            ->get();
    }
}
