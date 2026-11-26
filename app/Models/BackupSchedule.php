<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BackupSchedule extends Model
{
    use HasFactory;

    protected $table = 'backup_schedules';

    protected $fillable = [
        'name',
        'database_connection_id',
        'frequency',
        'time',
        'day_of_week',
        'day_of_month',
        'backup_type',
        'tables_to_backup',
        'keep_last_backups',
        'is_active',
        'last_run_at',
        'last_run_status',
    ];

    protected $casts = [
        'tables_to_backup' => 'array',
        'is_active' => 'boolean',
        'last_run_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Get the database connection this schedule backs up.
     */
    public function databaseConnection(): BelongsTo
    {
        return $this->belongsTo(DatabaseConnection::class);
    }

    /**
     * Get backup metadata for this schedule.
     */
    public function backups(): HasMany
    {
        return $this->hasMany(BackupMetadata::class, 'database_connection_id', 'database_connection_id');
    }

    /**
     * Get human-readable frequency with details.
     */
    public function getFrequencyLabelAttribute(): string
    {
        $label = ucfirst($this->frequency);

        if ($this->frequency === 'weekly' && $this->day_of_week) {
            $days = ['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
            $label .= ' ('.$days[(int) $this->day_of_week].')';
        }

        if ($this->frequency === 'monthly' && $this->day_of_month) {
            $label .= ' (Day '.$this->day_of_month.')';
        }

        return $label;
    }

    /**
     * Check if schedule should run now.
     */
    public function shouldRunNow(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        $now = now();
        $scheduleTime = $now->copy()->setTimeFromTimeString($this->time);

        // Allow 5 minute window for execution
        if ($now->diffInMinutes($scheduleTime) > 5) {
            return false;
        }

        switch ($this->frequency) {
            case 'daily':
                return true;
            case 'weekly':
                return $now->dayOfWeek == $this->day_of_week;
            case 'monthly':
                return $now->day == $this->day_of_month;
            default:
                return false;
        }
    }
}
