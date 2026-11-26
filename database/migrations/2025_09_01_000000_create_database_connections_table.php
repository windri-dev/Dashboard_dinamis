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
        Schema::create('database_connections', function (Blueprint $table) {
            $table->id();
            $table->string('name')->comment('Connection name/description');
            $table->string('driver')->default('mysql')->comment('Database driver (mysql, postgres, etc)');
            $table->string('host')->default('127.0.0.1')->comment('Database host');
            $table->string('port')->default('3306')->comment('Database port');
            $table->string('database')->comment('Database name');
            $table->string('username')->comment('Database username');
            $table->string('password')->nullable()->comment('Database password');
            $table->boolean('is_active')->default(true)->comment('Connection status');
            $table->timestamps();

            $table->index('is_active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('database_connections');
    }
};
