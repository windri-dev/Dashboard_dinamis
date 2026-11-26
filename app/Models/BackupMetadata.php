<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BackupMetadata extends Model
{
    use HasFactory;

    protected $table = 'backup_metadata';

    protected $fillable = [
        'name',
        'filename',
        'database_name',
        'database_connection_id',
        'backup_type',
        'tables_included',
        'file_size',
        'status',
        'notes',
        'backed_up_at',
    ];

    protected $casts = [
        'tables_included' => 'array',
        'backed_up_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the database connection this backup belongs to.
     */
    public function databaseConnection(): BelongsTo
    {
        return $this->belongsTo(DatabaseConnection::class, 'database_connection_id');
    }

    /**
     * Get all restore attempts for this backup.
     */
    public function restoreHistories(): HasMany
    {
        return $this->hasMany(BackupRestoreHistory::class);
    }

    /**
     * Get human-readable file size.
     */
    public function getFileSizeFormattedAttribute(): string
    {
        $bytes = $this->file_size;
        $units = ['B', 'KB', 'MB', 'GB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= (1 << (10 * $pow));

        return round($bytes, 2).' '.$units[$pow];
    }

    /**
     * Check if backup file exists.
     */
    public function fileExists(): bool
    {
        return \Illuminate\Support\Facades\Storage::disk('local')->exists('backups/'.$this->filename);
    }

    /**
     * Get tables count.
     */
    public function getTablesCountAttribute(): int
    {
        return $this->tables_included ? count($this->tables_included) : 0;
    }
}
