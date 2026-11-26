<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BackupRestoreHistory extends Model
{
    use HasFactory;

    protected $table = 'backup_restore_histories';

    protected $fillable = [
        'backup_metadata_id',
        'restored_to_database_connection_id',
        'restored_by_user_id',
        'status',
        'error_message',
        'rows_affected',
        'duration_seconds',
        'restored_at',
    ];

    protected $casts = [
        'restored_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the backup this restore is from.
     */
    public function backupMetadata(): BelongsTo
    {
        return $this->belongsTo(BackupMetadata::class);
    }

    /**
     * Get the target database connection.
     */
    public function targetDatabaseConnection(): BelongsTo
    {
        return $this->belongsTo(DatabaseConnection::class, 'restored_to_database_connection_id');
    }

    /**
     * Get the user who performed the restore.
     */
    public function restoredByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'restored_by_user_id');
    }

    /**
     * Check if restore was successful.
     */
    public function isSuccessful(): bool
    {
        return $this->status === 'success';
    }
}
