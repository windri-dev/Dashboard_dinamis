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
        Schema::create('backup_metadata', function (Blueprint $table) {
            $table->id();
            $table->string('name')->comment('Backup name/description');
            $table->string('filename')->unique()->comment('Actual SQL file name');
            $table->string('database_name')->comment('Source database name');
            $table->unsignedBigInteger('database_connection_id')->nullable()->comment('External DB connection, null = primary DB');
            $table->enum('backup_type', ['full', 'selective'])->default('full')->comment('Full or selective backup');
            $table->json('tables_included')->nullable()->comment('Array of table names included in backup');
            $table->bigInteger('file_size')->comment('File size in bytes');
            $table->enum('status', ['valid', 'invalid', 'corrupted', 'verified'])->default('valid')->comment('Backup integrity status');
            $table->text('notes')->nullable()->comment('Additional notes');
            $table->timestamp('backed_up_at')->useCurrent()->comment('When backup was created');
            $table->timestamps();

            // Indexes for efficient querying
            $table->index('database_name');
            $table->index('backed_up_at');
            $table->index('status');
            $table->index('backup_type');
            $table->foreign('database_connection_id', 'bm_db_conn_fk')
                ->references('id')->on('database_connections')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('backup_metadata');
    }
};
