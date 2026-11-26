<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\BackupMetadata;
use App\Models\BackupSchedule;
use App\Models\DynamicTable;
use App\Services\BackupScheduleService;
use App\Services\DatabaseBackupService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DatabaseBackupController extends Controller
{
    protected $backupService;

    protected $scheduleService;

    public function __construct(DatabaseBackupService $backupService, BackupScheduleService $scheduleService)
    {
        $this->backupService = $backupService;
        $this->scheduleService = $scheduleService;
    }

    /**
     * Display a listing of backups.
     */
    public function index()
    {
        $backups = BackupMetadata::orderBy('backed_up_at', 'desc')->paginate(15);
        $legacyBackups = $this->backupService->listBackups(); // Legacy file-based backups

        return view('settings.backup.index', compact('backups', 'legacyBackups'));
    }

    /**
     * Show selective backup form.
     */
    public function selectiveForm()
    {
        $tables = DynamicTable::where('is_active', true)->get();

        return view('settings.backup.selective', compact('tables'));
    }

    /**
     * Store a newly created full backup.
     */
    public function store()
    {
        try {
            $path = $this->backupService->generateBackup();
            $filename = basename($path);

            BackupMetadata::create([
                'name' => 'Full Backup - '.now()->format('Y-m-d H:i:s'),
                'filename' => $filename,
                'database_name' => DB::getDatabaseName(),
                'backup_type' => 'full',
                'tables_included' => null,
                'file_size' => Storage::disk('local')->size($path),
                'status' => 'valid',
                'backed_up_at' => now(),
            ]);

            return redirect()->route('settings.backups.index')->with('success', 'Backup database berhasil dibuat.');
        } catch (Exception $e) {
            return redirect()->route('settings.backups.index')->with('error', 'Gagal membuat backup: '.$e->getMessage());
        }
    }

    /**
     * Store a selective backup.
     */
    public function storeSelective(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'tables' => 'required|array|min:1',
            'tables.*' => 'string|exists:dynamic_tables,table_name',
        ]);

        try {
            $result = $this->backupService->generateSelectiveBackup(
                $request->input('tables'),
                $request->input('name')
            );

            return redirect()->route('settings.backups.index')
                ->with('success', 'Selective backup berhasil dibuat.');
        } catch (Exception $e) {
            return redirect()->route('settings.backups.selectiveForm')
                ->with('error', 'Gagal membuat selective backup: '.$e->getMessage());
        }
    }

    /**
     * Show backup details.
     */
    public function show(BackupMetadata $backup)
    {
        $restoreHistories = $backup->restoreHistories()->orderBy('restored_at', 'desc')->get();

        return view('settings.backup.show', compact('backup', 'restoreHistories'));
    }

    /**
     * Restore from a backup.
     */
    public function restore(Request $request, BackupMetadata $backup)
    {
        $request->validate([
            'target_connection' => 'nullable|exists:database_connections,id',
            'confirmed' => 'required|accepted',
        ]);

        try {
            // Create safety backup first
            $safetyBackup = $this->backupService->generateBackup();

            BackupMetadata::create([
                'name' => 'Safety Backup Before Restore - '.now()->format('Y-m-d H:i:s'),
                'filename' => basename($safetyBackup),
                'database_name' => DB::getDatabaseName(),
                'backup_type' => 'safety',
                'file_size' => Storage::disk('local')->size($safetyBackup),
                'status' => 'valid',
                'backed_up_at' => now(),
            ]);

            $targetConnection = $request->input('target_connection')
                ? 'dynamic_'.$request->input('target_connection')
                : null;

            $result = DB::transaction(function () use ($backup, $targetConnection) {
                return $this->backupService->restoreFromBackup(
                    'backups/'.$backup->filename,
                    $backup->id,
                    $targetConnection,
                    Auth::id()
                );
            });

            if ($result['status']) {
                return redirect()->route('settings.backups.show', $backup)
                    ->with('success', 'Database berhasil di-restore dari backup.');
            } else {
                return redirect()->route('settings.backups.show', $backup)
                    ->with('error', 'Restore gagal: '.$result['message']);
            }
        } catch (Exception $e) {
            return redirect()->route('settings.backups.show', $backup)
                ->with('error', 'Restore gagal: '.$e->getMessage());
        }
    }

    /**
     * Download the specified backup.
     */
    public function download(BackupMetadata $backup)
    {
        $path = 'backups/'.$backup->filename;
        if (Storage::disk('local')->exists($path)) {
            // Include both the backup name and the original filename (which has the timestamp)
            $cleanName = str_replace([' ', '/', '\\'], '_', $backup->name);
            $downloadName = $cleanName.'_'.$backup->filename;

            // Remove any characters that aren't letters, numbers, underscores, dashes or dots
            $downloadName = preg_replace('/[^A-Za-z0-9_\-\.]/', '', $downloadName);

            return response()->download(
                Storage::disk('local')->path($path),
                $downloadName
            );
        }
        abort(404, 'File backup tidak ditemukan.');
    }

    /**
     * Remove the specified backup.
     */
    public function destroy(BackupMetadata $backup)
    {
        try {
            if (Storage::disk('local')->exists('backups/'.$backup->filename)) {
                Storage::disk('local')->delete('backups/'.$backup->filename);
            }
            $backup->delete();

            return redirect()->route('settings.backups.index')
                ->with('success', 'Backup berhasil dihapus.');
        } catch (Exception $e) {
            return redirect()->route('settings.backups.index')
                ->with('error', 'Gagal menghapus backup.');
        }
    }

    /**
     * Show backup schedules.
     */
    public function scheduleIndex()
    {
        $schedules = BackupSchedule::paginate(10);

        return view('settings.backup.schedules', compact('schedules'));
    }

    /**
     * Show create/edit schedule form.
     */
    public function scheduleCreate($id = null)
    {
        $tables = DynamicTable::where('is_active', true)->get();
        $schedule = $id ? BackupSchedule::findOrFail($id) : null;

        return view('settings.backup.schedule-form', compact('tables', 'schedule'));
    }

    /**
     * Store a new backup schedule.
     */
    public function scheduleStore(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'frequency' => 'required|in:daily,weekly,monthly',
            'time' => 'required|regex:/^\d{2}:\d{2}$/',
            'day_of_week' => 'nullable|integer|min:0|max:6',
            'day_of_month' => 'nullable|integer|min:1|max:31',
            'backup_type' => 'required|in:full,selective',
            'tables_to_backup' => 'nullable|array',
            'keep_last_backups' => 'required|integer|min:1',
        ]);

        try {
            $this->scheduleService->createSchedule($request->all());

            return redirect()->route('settings.backups.scheduleIndex')
                ->with('success', 'Jadwal backup berhasil dibuat.');
        } catch (Exception $e) {
            return redirect()->route('settings.backups.scheduleCreate')
                ->with('error', 'Gagal membuat jadwal: '.$e->getMessage());
        }
    }

    /**
     * Update a backup schedule.
     */
    public function scheduleUpdate(Request $request, BackupSchedule $schedule)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'frequency' => 'required|in:daily,weekly,monthly',
            'time' => 'required|regex:/^\d{2}:\d{2}$/',
            'day_of_week' => 'nullable|integer|min:0|max:6',
            'day_of_month' => 'nullable|integer|min:1|max:31',
            'backup_type' => 'required|in:full,selective',
            'tables_to_backup' => 'nullable|array',
            'keep_last_backups' => 'required|integer|min:1',
            'is_active' => 'boolean',
        ]);

        try {
            $this->scheduleService->updateSchedule($schedule, $request->all());

            return redirect()->route('settings.backups.scheduleIndex')
                ->with('success', 'Jadwal backup berhasil diperbarui.');
        } catch (Exception $e) {
            return redirect()->route('settings.backups.scheduleIndex')
                ->with('error', 'Gagal memperbarui jadwal: '.$e->getMessage());
        }
    }

    /**
     * Delete a backup schedule.
     */
    public function scheduleDestroy(BackupSchedule $schedule)
    {
        try {
            $this->scheduleService->deleteSchedule($schedule);

            return redirect()->route('settings.backups.scheduleIndex')
                ->with('success', 'Jadwal backup berhasil dihapus.');
        } catch (Exception $e) {
            return redirect()->route('settings.backups.scheduleIndex')
                ->with('error', 'Gagal menghapus jadwal.');
        }
    }

    /**
     * Toggle schedule active status.
     */
    public function scheduleToggle(BackupSchedule $schedule)
    {
        $this->scheduleService->toggleSchedule($schedule);

        $status = $schedule->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()->route('settings.backups.scheduleIndex')
            ->with('success', 'Jadwal backup '.$status.'.');
    }
}
