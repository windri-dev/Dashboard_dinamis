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
        Schema::create('data_imports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('dynamic_table_id')->constrained()->onDelete('cascade')->comment('Target table for import');
            $table->unsignedBigInteger('imported_by_user_id')->nullable()->comment('User who performed import');
            $table->enum('file_format', ['sql', 'csv', 'json', 'xlsx'])->comment('Source file format');
            $table->string('original_filename')->comment('Original uploaded file name');
            $table->enum('status', ['success', 'failed', 'in_progress', 'cancelled'])->default('in_progress')->comment('Import status');
            $table->integer('total_records')->nullable()->comment('Total records in import file');
            $table->integer('imported_records')->default(0)->comment('Records successfully imported');
            $table->integer('skipped_records')->default(0)->comment('Records skipped due to errors');
            $table->text('error_message')->nullable()->comment('Error details if failed');
            $table->float('progress_percentage')->default(0)->comment('Import progress 0-100');
            $table->string('duration_seconds')->nullable()->comment('How long import took');
            $table->json('column_mapping')->nullable()->comment('Column mapping for CSV/Excel (source => target)');
            $table->timestamp('imported_at')->useCurrent()->comment('When import completed');
            $table->timestamps();

            // Indexes
            $table->index('status');
            $table->index('file_format');
            $table->index('imported_at');
            $table->foreign('imported_by_user_id', 'di_user_fk')
                ->references('id')->on('users')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('data_imports');
    }
};
