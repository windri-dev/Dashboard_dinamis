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
        Schema::create('backup_restore_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('backup_metadata_id')->constrained('backup_metadata')->onDelete('cascade')->comment('Reference to backup');
            $table->unsignedBigInteger('restored_to_database_connection_id')->nullable()->comment('Target DB connection, null = primary DB');
            $table->unsignedBigInteger('restored_by_user_id')->nullable()->comment('User who performed restore');
            $table->enum('status', ['success', 'failed', 'in_progress'])->default('in_progress')->comment('Restore status');
            $table->text('error_message')->nullable()->comment('Error details if failed');
            $table->integer('rows_affected')->nullable()->comment('Number of rows restored');
            $table->string('duration_seconds')->nullable()->comment('How long restore took');
            $table->timestamp('restored_at')->useCurrent()->comment('When restore was completed');
            $table->timestamps();

            // Indexes
            $table->index('status');
            $table->index('restored_at');
            $table->foreign('restored_to_database_connection_id', 'brh_db_conn_fk')
                ->references('id')->on('database_connections')->onDelete('set null');
            $table->foreign('restored_by_user_id', 'brh_user_fk')
                ->references('id')->on('users')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('backup_restore_histories');
    }
};
