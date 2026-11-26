<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * These indexes improve query performance for frequently accessed columns
     * and permission checking operations.
     */
    public function up(): void
    {
        // Index on permissions table for RBAC lookups
        if (Schema::hasTable('permissions')) {
            Schema::table('permissions', function (Blueprint $table) {
                if (! $this->hasIndex('permissions', 'permissions_menu_id_index')) {
                    $table->index('menu_id');
                }
                if (! $this->hasIndex('permissions', 'permissions_action_id_index')) {
                    $table->index('action_id');
                }
                if (! $this->hasIndex('permissions', 'idx_menu_action')) {
                    $table->index(['menu_id', 'action_id']);
                }
            });
        }

        // Index on table_columns for dynamic table operations
        if (Schema::hasTable('table_columns')) {
            Schema::table('table_columns', function (Blueprint $table) {
                if (! $this->hasIndex('table_columns', 'table_columns_dynamic_table_id_index')) {
                    $table->index('dynamic_table_id');
                }
            });
        }

        // Index on api_access_logs for API analytics (already has some indexes)
        if (Schema::hasTable('api_access_logs')) {
            Schema::table('api_access_logs', function (Blueprint $table) {
                if (! $this->hasIndex('api_access_logs', 'idx_api_endpoint_id')) {
                    $table->index('api_endpoint_id');
                }
            });
        }

        // Index on dynamic_tables for active lookups
        if (Schema::hasTable('dynamic_tables')) {
            Schema::table('dynamic_tables', function (Blueprint $table) {
                if (! $this->hasIndex('dynamic_tables', 'dynamic_tables_is_active_index')) {
                    $table->index('is_active');
                }
            });
        }

        // Index on users for role lookups
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (! $this->hasIndex('users', 'users_role_id_index')) {
                    $table->index('role_id');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Drop indexes if rolling back
        Schema::table('permissions', function (Blueprint $table) {
            $indexesToDrop = ['permissions_menu_id_index', 'permissions_action_id_index', 'idx_menu_action'];
            foreach ($indexesToDrop as $index) {
                if ($this->hasIndex('permissions', $index)) {
                    $table->dropIndex($index);
                }
            }
        });

        Schema::table('table_columns', function (Blueprint $table) {
            if ($this->hasIndex('table_columns', 'table_columns_dynamic_table_id_index')) {
                $table->dropIndex('table_columns_dynamic_table_id_index');
            }
        });

        Schema::table('api_access_logs', function (Blueprint $table) {
            if ($this->hasIndex('api_access_logs', 'idx_api_endpoint_id')) {
                $table->dropIndex('idx_api_endpoint_id');
            }
        });

        Schema::table('dynamic_tables', function (Blueprint $table) {
            if ($this->hasIndex('dynamic_tables', 'dynamic_tables_is_active_index')) {
                $table->dropIndex('dynamic_tables_is_active_index');
            }
        });

        Schema::table('users', function (Blueprint $table) {
            if ($this->hasIndex('users', 'users_role_id_index')) {
                $table->dropIndex('users_role_id_index');
            }
        });
    }

    /**
     * Check if an index exists on a table
     */
    private function hasIndex(string $table, string $index): bool
    {
        $indexes = Schema::getIndexes($table);

        return collect($indexes)->pluck('name')->contains($index);
    }
};
