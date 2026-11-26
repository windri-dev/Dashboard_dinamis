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
        Schema::table('table_columns', function (Blueprint $table) {
            if (! Schema::hasColumn('table_columns', 'is_unique')) {
                $table->boolean('is_unique')->default(false)->after('is_active');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('table_columns', function (Blueprint $table) {
            if (Schema::hasColumn('table_columns', 'is_unique')) {
                $table->dropColumn('is_unique');
            }
        });
    }
};
