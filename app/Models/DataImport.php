<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DataImport extends Model
{
    use HasFactory;

    protected $table = 'data_imports';

    protected $fillable = [
        'dynamic_table_id',
        'imported_by_user_id',
        'file_format',
        'original_filename',
        'status',
        'total_records',
        'imported_records',
        'skipped_records',
        'error_message',
        'progress_percentage',
        'duration_seconds',
        'column_mapping',
        'imported_at',
    ];

    protected $casts = [
        'column_mapping' => 'array',
        'imported_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the target table for this import.
     */
    public function dynamicTable(): BelongsTo
    {
        return $this->belongsTo(DynamicTable::class);
    }

    /**
     * Get the user who performed the import.
     */
    public function importedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'imported_by_user_id');
    }

    /**
     * Check if import was successful.
     */
    public function isSuccessful(): bool
    {
        return $this->status === 'success';
    }

    /**
     * Get success rate as percentage.
     */
    public function getSuccessRateAttribute(): float
    {
        if (! $this->total_records) {
            return 0;
        }

        return ($this->imported_records / $this->total_records) * 100;
    }

    /**
     * Update progress.
     */
    public function updateProgress(int $imported, int $total, ?float $percentage = null): void
    {
        $this->update([
            'imported_records' => $imported,
            'total_records' => $total,
            'progress_percentage' => $percentage ?? (($imported / $total) * 100),
        ]);
    }

    /**
     * Mark import as complete.
     */
    public function markComplete(int $durationSeconds): void
    {
        $this->update([
            'status' => 'success',
            'duration_seconds' => $durationSeconds,
            'progress_percentage' => 100,
            'imported_at' => now(),
        ]);
    }

    /**
     * Mark import as failed.
     */
    public function markFailed(string $errorMessage): void
    {
        $this->update([
            'status' => 'failed',
            'error_message' => $errorMessage,
            'imported_at' => now(),
        ]);
    }
}
