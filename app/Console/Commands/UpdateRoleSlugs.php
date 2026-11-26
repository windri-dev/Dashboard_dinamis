<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class UpdateRoleSlugs extends Command
{
    protected $signature = 'roles:update-slugs';

    protected $description = 'Update role slugs from role names';

    public function handle()
    {
        $roles = DB::table('roles')->get();

        foreach ($roles as $role) {
            $slug = Str::slug($role->role);

            DB::table('roles')
                ->where('id', $role->id)
                ->update(['slug' => $slug]);

            $this->info("Updated role '{$role->role}' (ID: {$role->id}) with slug '{$slug}'");
        }

        $this->info("\n✅ All role slugs updated successfully!");

        return 0;
    }
}
