<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('backup_schedules', function (Blueprint $table) {
            $table->id();
            $table->string('name')->comment('Schedule name');
            $table->unsignedBigInteger('database_connection_id')->nullable()->comment('Database to backup, null = primary');
            $table->enum('frequency', ['daily', 'weekly', 'monthly'])->comment('Backup frequency');
            $table->string('time')->comment('Time to run backup (HH:MM format)');
            $table->string('day_of_week')->nullable()->comment('For weekly: 0-6 (0=Sunday)');
            $table->integer('day_of_month')->nullable()->comment('For monthly: 1-31');
            $table->enum('backup_type', ['full', 'selective'])->default('full')->comment('Full or selective backup');
            $table->json('tables_to_backup')->nullable()->comment('Array of table names for selective backup');
            $table->integer('keep_last_backups')->default(5)->comment('Cleanup: keep last N backups');
            $table->boolean('is_active')->default(true)->comment('Enable/disable schedule');
            $table->timestamp('last_run_at')->nullable()->comment('Last execution time');
            $table->string('last_run_status')->nullable()->comment('Success or error message');
            $table->timestamps();

            // Indexes
            $table->index('is_active');
            $table->index('frequency');
            $table->index('last_run_at');
            $table->foreign('database_connection_id', 'bs_db_conn_fk')
                ->references('id')->on('database_connections')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('backup_schedules');
    }
};
