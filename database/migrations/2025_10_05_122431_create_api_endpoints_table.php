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
        Schema::create('api_endpoints', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('slug', 100)->unique();
            $table->string('endpoint', 255);
            $table->enum('method', ['GET', 'POST', 'PUT', 'DELETE']);
            $table->string('table_name')->nullable();
            $table->json('allowed_columns')->nullable()->comment('Specific columns allowed to be returned by the API. Null means all columns.');
            $table->json('pagination_settings')->nullable()->comment('Pagination configuration for this endpoint');
            $table->foreignId('permission_id')->nullable()->constrained('permissions')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->boolean('use_ip_restriction')->default(false);
            $table->json('ip_whitelist')->nullable();
            $table->json('ip_blacklist')->nullable();
            $table->boolean('use_rate_limit')->default(false);
            $table->integer('rate_limit_max')->default(60);
            $table->integer('rate_limit_period')->default(60);
            $table->text('description')->nullable();
            $table->timestamps();

            // Indexes
            $table->index('slug');
            $table->index('table_name');
            $table->index('endpoint');
            $table->index('is_active');

            // Performance Indexes
            $table->index(['table_name', 'is_active'], 'idx_table_active');
            $table->index(['name', 'endpoint'], 'idx_search_fields');
            $table->index('method', 'idx_method');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('api_endpoints');
    }
};
