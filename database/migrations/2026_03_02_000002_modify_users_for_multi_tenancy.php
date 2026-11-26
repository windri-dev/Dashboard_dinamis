<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Add company relationship
            $table->foreignId('company_id')
                ->nullable()
                ->constrained('companies')
                ->cascadeOnDelete();

            // Role within company
            $table->enum('role_in_company', ['owner', 'admin', 'manager', 'user', 'viewer'])
                ->default('user');

            // Invite token for onboarding
            $table->string('invite_token', 255)->nullable()->unique();
            $table->timestamp('invite_accepted_at')->nullable();

            // Status
            $table->boolean('is_active')->default(true);
            $table->timestamp('activated_at')->nullable();

            // Indexes
            $table->index(['company_id', 'is_active']);
            $table->index('invite_token');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeignIdFor('companies');
            $table->dropColumn([
                'company_id',
                'role_in_company',
                'invite_token',
                'invite_accepted_at',
                'is_active',
                'activated_at',
            ]);
        });
    }
};
