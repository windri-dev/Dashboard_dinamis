<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('companies', function (Blueprint $table) {
            $table->id();

            // Basic Info
            $table->string('name', 255);
            $table->string('slug', 255)->unique();
            $table->string('email', 255)->unique();

            // Custom Domain (optional)
            $table->string('domain', 255)->nullable()->unique();
            $table->string('subdomain', 255)->nullable()->unique();

            // Plan Information
            $table->enum('plan', ['starter', 'professional', 'enterprise'])->default('starter');
            $table->timestamp('plan_expires_at')->nullable();

            // Limits
            $table->integer('user_limit')->default(5);
            $table->integer('table_limit')->default(10);
            $table->integer('api_requests_per_month')->default(100000);
            $table->integer('storage_limit_mb')->default(1024);

            // Settings & Branding
            $table->json('settings')->nullable();
            $table->json('branding')->nullable();
            $table->json('features')->nullable();

            // Status
            $table->boolean('is_active')->default(true);
            $table->timestamp('suspended_at')->nullable();
            $table->text('suspension_reason')->nullable();

            // Metadata
            $table->foreignId('owner_id')->constrained('users')->cascadeOnDelete();
            $table->text('description')->nullable();

            // Audit
            $table->timestamps();
            $table->softDeletes();

            // Indexes
            $table->index('slug');
            $table->index('domain');
            $table->index('is_active');
            $table->index(['plan', 'plan_expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('companies');
    }
};
