<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tables to make multi-tenant
        $tenantTables = [
            'dynamic_tables',
            'table_columns',
            'dynamic_menus',
            'dynamic_menu_items',
            'permissions',
            'api_endpoints',
            'api_access_logs',
            'api_rate_limits',
            'backup_schedules',
            'backup_metadata',
            'backup_restore_histories',
            'data_imports',
            'database_connections',
        ];

        foreach ($tenantTables as $table) {
            if (Schema::hasTable($table)) {
                Schema::table($table, function (Blueprint $table) {
                    if (! Schema::hasColumn($table->getTable(), 'company_id')) {
                        $table->foreignId('company_id')
                            ->nullable()
                            ->constrained('companies')
                            ->cascadeOnDelete();

                        $table->index('company_id');
                        $table->index(['company_id', 'id']);
                    }
                });
            }
        }
    }

    public function down(): void
    {
        $tenantTables = [
            'dynamic_tables',
            'table_columns',
            'dynamic_menus',
            'dynamic_menu_items',
            'permissions',
            'api_endpoints',
            'api_access_logs',
            'api_rate_limits',
            'backup_schedules',
            'backup_metadata',
            'backup_restore_histories',
            'data_imports',
            'database_connections',
        ];

        foreach ($tenantTables as $table) {
            if (Schema::hasTable($table)) {
                Schema::table($table, function (Blueprint $table) {
                    if (Schema::hasColumn($table->getTable(), 'company_id')) {
                        $table->dropForeignIdFor('companies');
                        $table->dropIndex(['company_id']);
                        $table->dropIndex(['company_id', 'id']);
                        $table->dropColumn('company_id');
                    }
                });
            }
        }
    }
};
