<?php

namespace App\Console\Commands;

use App\Models\Roles;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class CreateAdminUser extends Command
{
    protected $signature = 'user:create-admin';

    protected $description = 'Create admin users';

    public function handle()
    {
        // Ensure SuperAdmin role exists
        $role = Roles::firstOrCreate([
            'role' => 'SuperAdmin',
        ], [
            'akses' => 'Full access',
        ]);

        // Create admin user
        $admin = User::updateOrCreate([
            'username' => 'admin',
        ], [
            'nama' => 'Administrator',
            'password' => Hash::make('admin123'),
            'role_id' => $role->id,
        ]);

        // Create/Update Rudalpolo user
        $rudal = User::updateOrCreate([
            'username' => 'Rudalpolo',
        ], [
            'nama' => 'Rudalpolo',
            'password' => Hash::make('admin123'),
            'role_id' => $role->id,
        ]);

        $this->info('Users created successfully!');
        $this->info('admin - password: admin123');
        $this->info('Rudalpolo - password: admin123');

        // Show all users
        $this->info("\nAll users:");
        foreach (User::all() as $user) {
            $this->info("- {$user->username} (ID: {$user->id})");
        }
    }
}
