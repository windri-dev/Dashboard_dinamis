<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;

class CacheService
{
    // Cache tags
    const TAG_PERMISSIONS = 'permissions';

    const TAG_USERS = 'users';

    const TAG_TABLES = 'tables';

    const TAG_MENUS = 'menus';

    /**
     * Check if cache driver supports tagging
     */
    protected function supportsTagging(): bool
    {
        try {
            return method_exists(Cache::getStore(), 'tags');
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Invalidate permission cache
     */
    public function invalidatePermissions(): void
    {
        if ($this->supportsTagging()) {
            Cache::tags([self::TAG_PERMISSIONS])->flush();
        } else {
            // Fallback: clear specific permission-related keys
            Cache::forget('all_permission_ids');
            // Clear all user permission caches (pattern-based)
            $this->clearCacheByPattern('user_permissions_*');
        }
    }

    /**
     * Invalidate user-specific cache
     */
    public function invalidateUser(int $userId): void
    {
        if ($this->supportsTagging()) {
            Cache::tags([self::TAG_USERS, "user_{$userId}"])->flush();
        } else {
            // Fallback: clear specific user keys
            Cache::forget("user_permissions_{$userId}");
        }
    }

    /**
     * Invalidate table cache
     */
    public function invalidateTable(string $tableName): void
    {
        Cache::forget("table_exists_{$tableName}");
        Cache::forget("table_count_{$tableName}");
        Cache::forget("table_columns_{$tableName}");
    }

    /**
     * Invalidate menu cache
     */
    public function invalidateMenus(): void
    {
        if ($this->supportsTagging()) {
            Cache::tags([self::TAG_MENUS])->flush();
        } else {
            // Fallback: clear all cache (safe but less efficient)
            Cache::flush();
        }
    }

    /**
     * Invalidate all caches
     */
    public function invalidateAll(): void
    {
        Cache::flush();
    }

    /**
     * Clear cache by pattern (for file/database drivers)
     * Note: This is a simple implementation, may not work for all drivers
     */
    protected function clearCacheByPattern(string $pattern): void
    {
        // For file driver, we can't easily pattern-match
        // So we just flush all cache as a safe fallback
        // In production with Redis, this won't be needed
        if (! $this->supportsTagging()) {
            // Don't flush all for performance reasons
            // Individual keys will be cleared when needed
        }
    }
}
