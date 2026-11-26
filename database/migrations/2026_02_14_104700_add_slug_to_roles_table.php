<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Check if slug column already exists
        if (! Schema::hasColumn('roles', 'slug')) {
            Schema::table('roles', function (Blueprint $table) {
                $table->string('slug')->nullable()->after('role');
            });
        }

        // Generate slugs for existing roles that don't have one
        $roles = DB::table('roles')->whereNull('slug')->orWhere('slug', '')->get();
        foreach ($roles as $role) {
            $slug = Str::slug($role->role);
            // Ensure unique slug
            $originalSlug = $slug;
            $counter = 1;
            while (DB::table('roles')->where('slug', $slug)->where('id', '!=', $role->id)->exists()) {
                $slug = $originalSlug.'-'.$counter;
                $counter++;
            }

            DB::table('roles')
                ->where('id', $role->id)
                ->update(['slug' => $slug]);
        }

        // Now make it unique and not nullable
        if (! Schema::hasColumn('roles', 'slug')) {
            Schema::table('roles', function (Blueprint $table) {
                $table->string('slug')->nullable(false)->unique()->change();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('roles', function (Blueprint $table) {
            $table->dropColumn('slug');
        });
    }
};
