<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Company extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'name',
        'slug',
        'email',
        'domain',
        'subdomain',
        'plan',
        'plan_expires_at',
        'user_limit',
        'table_limit',
        'api_requests_per_month',
        'storage_limit_mb',
        'settings',
        'branding',
        'features',
        'is_active',
        'suspended_at',
        'suspension_reason',
        'owner_id',
        'description',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'settings' => 'array',
        'branding' => 'array',
        'features' => 'array',
        'plan_expires_at' => 'datetime',
        'suspended_at' => 'datetime',
    ];

    // RELATIONSHIPS
    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function activeUsers()
    {
        return $this->users()->where('is_active', true);
    }

    public function dynamicTables()
    {
        return $this->hasMany(DynamicTable::class);
    }

    public function menus()
    {
        return $this->hasMany(DynamicMenu::class);
    }

    public function permissions()
    {
        return $this->hasMany(Permission::class);
    }

    public function apiEndpoints()
    {
        return $this->hasMany(ApiEndpoint::class);
    }

    public function databaseConnections()
    {
        return $this->hasMany(DatabaseConnection::class);
    }

    public function backups()
    {
        return $this->hasMany(BackupMetadata::class);
    }

    // SCOPES
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeBySlug($query, $slug)
    {
        return $query->where('slug', $slug);
    }

    public function scopeByDomain($query, $domain)
    {
        return $query->where('domain', $domain)->orWhere('subdomain', $domain);
    }

    // METHODS
    /**
     * Check if company has used their user limit
     */
    public function hasExceededUserLimit(): bool
    {
        return $this->activeUsers()->count() >= $this->user_limit;
    }

    /**
     * Check if company has used their table limit
     */
    public function hasExceededTableLimit(): bool
    {
        return $this->dynamicTables()->count() >= $this->table_limit;
    }

    /**
     * Check if plan is still active
     */
    public function isPlanActive(): bool
    {
        if (! $this->plan_expires_at) {
            return true;
        }

        return now() < $this->plan_expires_at;
    }

    /**
     * Suspend company (no access)
     */
    public function suspend(string $reason): void
    {
        $this->update([
            'is_active' => false,
            'suspended_at' => now(),
            'suspension_reason' => $reason,
        ]);
    }

    /**
     * Unsuspend company
     */
    public function unsuspend(): void
    {
        $this->update([
            'is_active' => true,
            'suspended_at' => null,
            'suspension_reason' => null,
        ]);
    }

    /**
     * Check if feature is enabled for this company
     */
    public function hasFeature(string $feature): bool
    {
        $features = $this->features ?? [];

        return in_array($feature, $features);
    }

    /**
     * Get company settings with default fallback
     */
    public function getSetting(string $key, $default = null)
    {
        return data_get($this->settings ?? [], $key, $default);
    }
}
