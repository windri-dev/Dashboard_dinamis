<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DatabaseConnection extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'driver',
        'host',
        'port',
        'database',
        'username',
        'password',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'password' => 'encrypted',
        'username' => 'encrypted',
    ];

    /**
     * Get the dynamic tables associated with this connection.
     */
    public function dynamicTables()
    {
        return $this->hasMany(DynamicTable::class, 'database_connection_id');
    }

    /**
     * Get backup metadata for this database connection.
     */
    public function backups()
    {
        return $this->hasMany(BackupMetadata::class, 'database_connection_id');
    }

    /**
     * Get restore histories for databases restored to this connection.
     */
    public function restoreHistories()
    {
        return $this->hasMany(BackupRestoreHistory::class, 'restored_to_database_connection_id');
    }

    /**
     * Get backup schedules for this connection.
     */
    public function backupSchedules()
    {
        return $this->hasMany(BackupSchedule::class);
    }

    /**
     * Set the connection configuration dynamically.
     */
    public function setAsActive()
    {
        // Try to get template from config, fallback to default mysql if not found
        $template = config("database.connections.{$this->driver}") ?? config('database.connections.mysql') ?? [];

        $config = array_merge($template, [
            'driver' => $this->driver,
            'host' => $this->host,
            'port' => $this->port,
            'database' => $this->database,
            'username' => $this->username,
            'password' => $this->password,
            'unix_socket' => null,
            'url' => null,
        ]);

        $connName = 'dynamic_' . $this->id;
        config(['database.connections.' . $connName => $config]);

        // Purge the connection cache to ensure Laravel uses the fresh configuration 
        // instead of a potentially cached older configuration
        \Illuminate\Support\Facades\DB::purge($connName);

        return $connName;
    }
}
